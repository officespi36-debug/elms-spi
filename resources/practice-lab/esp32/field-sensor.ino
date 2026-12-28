// SPILMS field sensor for ESP32
//
// Libraries (Arduino IDE > Library Manager): "DHT sensor library" and "Adafruit Unified Sensor", both by Adafruit
// Board: "ESP32 Dev Module"
//
// Wires
//   Soil probe   VCC -> 3V3   GND -> GND   AOUT -> GPIO 34
//   DHT22        VCC -> 3V3   GND -> GND   DATA -> GPIO 4   (a bare DHT22 also needs 10k between DATA and 3V3)
// Use 3V3 for the soil probe, never 5V: the ESP32 pin can be damaged.

#include <WiFi.h>
#include <WiFiClientSecure.h>
#include <HTTPClient.h>
#include <DHT.h>

// ---- Write your Wi-Fi here (2.4 GHz) ----
const char* WIFI_NAME = "YOUR_WIFI_NAME";
const char* WIFI_PASSWORD = "YOUR_WIFI_PASSWORD";

// ---- Filled in by SPILMS. The key belongs to this device only: do not share it. ----
const char* URL = "{{URL}}";
const char* DEVICE_KEY = "{{KEY}}";

const int SOIL_PIN = 34;
const int DHT_PIN = 4;
const int LED_PIN = 2;

// The certificate authorities that may vouch for the site.
const char ROOTS[] = R"PEM(
{{ROOTS}}
)PEM";

struct Reading {
  uint32_t n;
  uint32_t taken;  // millis()
  int soil;
  float t;
  float h;
};

const int KEEP = 300;  // readings kept while there is no connection; the oldest go first
const int BATCH = 20;
Reading kept[KEEP];
int first = 0, total = 0;

DHT dht(DHT_PIN, DHT22);
uint32_t boot, nextNumber = 0, lastReading = 0, lastTry = 0;
uint32_t interval = 10;  // seconds; SPILMS sends the real one
bool started = false;

int readSoil() {
  long sum = 0;
  for (int i = 0; i < 20; i++) {
    sum += analogRead(SOIL_PIN);
    delay(5);
  }
  return sum / 20;
}

void measure() {
  Reading r = { nextNumber++, millis(), readSoil(), dht.readTemperature(), dht.readHumidity() };
  if (total == KEEP) {
    first = (first + 1) % KEEP;
    total--;
  }
  kept[(first + total++) % KEEP] = r;
  Serial.printf("Reading %lu: soil %d, temperature %.1f C, humidity %.1f %%\n", (unsigned long)r.n, r.soil, r.t, r.h);
  if (isnan(r.t)) Serial.println("  DHT22 does not answer. Check its wires.");
}

String toJson(int count) {
  String json = "{\"boot\":" + String(boot) + ",\"readings\":[";
  for (int i = 0; i < count; i++) {
    const Reading& r = kept[(first + i) % KEEP];
    if (i) json += ',';
    json += "{\"n\":" + String(r.n) + ",\"age\":" + String((millis() - r.taken) / 1000) + ",\"soil\":" + String(r.soil);
    json += ",\"t\":" + (isnan(r.t) ? String("null") : String(r.t, 1));
    json += ",\"h\":" + (isnan(r.h) ? String("null") : String(r.h, 1)) + "}";
  }
  return json + "]}";
}

// Sends the oldest readings. They are dropped only after SPILMS has answered that it has them.
bool send() {
  const int count = min(total, BATCH);
  const bool secure = String(URL).startsWith("https");
  WiFiClientSecure safe;
  WiFiClient plain;
  safe.setCACert(ROOTS);
  HTTPClient http;
  http.setConnectTimeout(15000);
  http.setTimeout(20000);
  if (!(secure ? http.begin(safe, URL) : http.begin(plain, URL))) return false;
  http.addHeader("Content-Type", "application/json");
  http.addHeader("Accept", "application/json");
  http.addHeader("X-Device-Key", DEVICE_KEY);
  const int status = http.POST(toJson(count));
  const String answer = status > 0 ? http.getString() : http.errorToString(status);
  http.end();

  const int at = answer.indexOf("\"interval\":");
  if (at >= 0) {
    const long seconds = answer.substring(at + 11).toInt();
    if (seconds >= 5 && seconds <= 3600) interval = seconds;
  }
  if (status == 200) {
    first = (first + count) % KEEP;
    total -= count;
    Serial.printf("Sent %d. Next reading in %lu s.\n", count, (unsigned long)interval);
    digitalWrite(LED_PIN, HIGH);
    delay(80);
    digitalWrite(LED_PIN, LOW);
    return true;
  }
  if (status == 422) {  // never accepted, however often it is sent
    first = (first + count) % KEEP;
    total -= count;
  }
  Serial.printf("Not sent (%d): %s\n", status, answer.c_str());
  if (status == 401) Serial.println("  The key is wrong. Get a new program from SPILMS.");
  return false;
}

void setup() {
  Serial.begin(115200);
  delay(500);
  pinMode(LED_PIN, OUTPUT);
  analogReadResolution(12);
  dht.begin();
  boot = esp_random();
  WiFi.mode(WIFI_STA);
  WiFi.setAutoReconnect(true);
  WiFi.begin(WIFI_NAME, WIFI_PASSWORD);
  Serial.printf("Connecting to %s\n", WIFI_NAME);
  delay(2000);  // the DHT22 needs a moment
}

void loop() {
  if (!started || millis() - lastReading >= interval * 1000UL) {
    started = true;
    lastReading = millis();
    measure();
    lastTry = 0;  // a new reading is sent at once
  }
  if (total > 0 && (lastTry == 0 || millis() - lastTry >= 15000UL)) {
    if (WiFi.status() == WL_CONNECTED) {
      // Go on at once while there are readings waiting from the time without a connection.
      lastTry = send() && total > 0 ? millis() - 13000UL : millis();
    } else {
      Serial.println("No Wi-Fi yet. The readings are kept.");
      lastTry = millis();
    }
    if (lastTry == 0) lastTry = 1;
  }
  delay(50);
}
