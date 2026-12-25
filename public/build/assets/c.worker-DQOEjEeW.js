(function() {
	var __create = Object.create, __defProp = Object.defineProperty, __getOwnPropDesc = Object.getOwnPropertyDescriptor, __getOwnPropNames = Object.getOwnPropertyNames, __getProtoOf = Object.getPrototypeOf, __hasOwnProp = Object.prototype.hasOwnProperty, __esmMin = (e, r, p) => () => {
		if (p) throw p[0];
		try {
			return e && (r = e(e = 0)), r;
		} catch (i) {
			throw p = [i], i;
		}
	}, __commonJSMin = (e, r) => () => (r || (e((r = { exports: {} }).exports, r), e = null), r.exports), __exportAll = (e, r) => {
		let p = {};
		for (var i in e) __defProp(p, i, {
			get: e[i],
			enumerable: !0
		});
		return r || __defProp(p, Symbol.toStringTag, { value: "Module" }), p;
	}, __copyProps = (e, r, p, i) => {
		if (r && typeof r == "object" || typeof r == "function") for (var n = __getOwnPropNames(r), $ = 0, F = n.length, l; $ < F; $++) l = n[$], !__hasOwnProp.call(e, l) && l !== p && __defProp(e, l, {
			get: ((u) => r[u]).bind(null, l),
			enumerable: !(i = __getOwnPropDesc(r, l)) || i.enumerable
		});
		return e;
	}, __toESM = (e, r, p) => (p = e != null ? __create(__getProtoOf(e)) : {}, __copyProps(r || !e || !e.__esModule ? __defProp(p, "default", {
		value: e,
		enumerable: !0
	}) : p, e)), __toCommonJS = (e) => __hasOwnProp.call(e, "module.exports") ? e["module.exports"] : __copyProps(__defProp({}, "__esModule", { value: !0 }), e), require_lodash = __commonJSMin(((e, r) => {
		(function() {
			var p, i = "4.18.1", n = 200, $ = "Unsupported core-js use. Try https://npms.io/search?q=ponyfill.", F = "Expected a function", l = "Invalid `variable` option passed into `_.template`", u = "Invalid `imports` option passed into `_.template`", f = "__lodash_hash_undefined__", E = 500, L = "__lodash_placeholder__", h = 1, y = 2, T = 4, m = 1, O = 2, M = 1, W = 2, Q = 4, Z = 8, k = 16, te = 32, ie = 64, ue = 128, Se = 256, Xe = 512, Oe = 30, be = "...", Fr = 800, yr = 16, qe = 1, Is = 2, Ls = 3, Jr = Infinity, mr = 9007199254740991, Ds = 17976931348623157e292, Br = NaN, Ge = 4294967295, Ps = Ge - 1, hs = Ge >>> 1, U = [
				["ary", ue],
				["bind", M],
				["bindKey", W],
				["curry", Z],
				["curryRight", k],
				["flip", Xe],
				["partial", te],
				["partialRight", ie],
				["rearg", Se]
			], V = "[object Arguments]", H = "[object Array]", ne = "[object AsyncFunction]", K = "[object Boolean]", j = "[object Date]", ce = "[object DOMException]", oe = "[object Error]", cr = "[object Function]", _r = "[object GeneratorFunction]", Ce = "[object Map]", cp = "[object Number]", yn = "[object Null]", Ar = "[object Object]", Qi = "[object Promise]", mn = "[object Proxy]", op = "[object RegExp]", ir = "[object Set]", up = "[object String]", Sp = "[object Symbol]", _n = "[object Undefined]", lp = "[object WeakMap]", Tn = "[object WeakSet]", fp = "[object ArrayBuffer]", Xr = "[object DataView]", ds = "[object Float32Array]", vs = "[object Float64Array]", ys = "[object Int8Array]", ms = "[object Int16Array]", _s = "[object Int32Array]", Ts = "[object Uint8Array]", xs = "[object Uint8ClampedArray]", Ss = "[object Uint16Array]", bs = "[object Uint32Array]", xn = /\b__p \+= '';/g, Sn = /\b(__p \+=) '' \+/g, bn = /(__e\(.*?\)|\b__t\)) \+\n'';/g, Vi = /&(?:amp|lt|gt|quot|#39);/g, ki = /[&<>"']/g, Cn = RegExp(Vi.source), wn = RegExp(ki.source), Rn = /<%-([\s\S]+?)%>/g, On = /<%([\s\S]+?)%>/g, Ki = /<%=([\s\S]+?)%>/g, Nn = /\.|\[(?:[^[\]]*|(["'])(?:(?!\1)[^\\]|\\.)*?\1)\]/, Mn = /^\w*$/, Un = /[^.[\]]+|\[(?:(-?\d+(?:\.\d+)?)|(["'])((?:(?!\2)[^\\]|\\.)*?)\2)\]|(?=(?:\.|\[\])(?:\.|\[\]|$))/g, Cs = /[\\^$.*+?()[\]{}|]/g, Bn = RegExp(Cs.source), ws = /^\s+/, Hn = /\s/, Wn = /\{(?:\n\/\* \[wrapped with .+\] \*\/)?\n?/, zn = /\{\n\/\* \[wrapped with (.+)\] \*/, qn = /,? & /, Gn = /[^\x00-\x2f\x3a-\x40\x5b-\x60\x7b-\x7f]+/g, Ji = /[()=,{}\[\]\/\s]/, Qn = /\\(\\)?/g, Vn = /\$\{([^\\}]*(?:\\.[^\\}]*)*)\}/g, Xi = /\w*$/, kn = /^[-+]0x[0-9a-f]+$/i, Kn = /^0b[01]+$/i, Jn = /^\[object .+?Constructor\]$/, Xn = /^0o[0-7]+$/i, Zn = /^(?:0|[1-9]\d*)$/, Yn = /[\xc0-\xd6\xd8-\xf6\xf8-\xff\u0100-\u017f]/g, bp = /($^)/, jn = /['\n\r\u2028\u2029\\]/g, Cp = "\\ud800-\\udfff", Zi = "\\u0300-\\u036f\\ufe20-\\ufe2f\\u20d0-\\u20ff", Yi = "\\u2700-\\u27bf", ji = "a-z\\xdf-\\xf6\\xf8-\\xff", e$ = "\\xac\\xb1\\xd7\\xf7", r$ = "\\x00-\\x2f\\x3a-\\x40\\x5b-\\x60\\x7b-\\xbf", p$ = "\\u2000-\\u206f", s$ = " \\t\\x0b\\f\\xa0\\ufeff\\n\\r\\u2028\\u2029\\u1680\\u180e\\u2000\\u2001\\u2002\\u2003\\u2004\\u2005\\u2006\\u2007\\u2008\\u2009\\u200a\\u202f\\u205f\\u3000", eg = "A-Z\\xc0-\\xd6\\xd8-\\xde", rg = "\\ufe0e\\ufe0f", pg = e$ + r$ + p$ + s$, Rs = "['’]", i$ = "[" + Cp + "]", sg = "[" + pg + "]", wp = "[" + Zi + "]", ig = "\\d+", g$ = "[" + Yi + "]", gg = "[" + ji + "]", tg = "[^" + Cp + pg + ig + Yi + ji + eg + "]", Os = "\\ud83c[\\udffb-\\udfff]", t$ = "(?:" + wp + "|" + Os + ")", ng = "[^" + Cp + "]", Ns = "(?:\\ud83c[\\udde6-\\uddff]){2}", Ms = "[\\ud800-\\udbff][\\udc00-\\udfff]", Zr = "[" + eg + "]", $g = "\\u200d", ag = "(?:" + gg + "|" + tg + ")", n$ = "(?:" + Zr + "|" + tg + ")", cg = "(?:" + Rs + "(?:d|ll|m|re|s|t|ve))?", og = "(?:" + Rs + "(?:D|LL|M|RE|S|T|VE))?", ug = t$ + "?", lg = "[" + rg + "]?", $$ = "(?:" + $g + "(?:" + [
				ng,
				Ns,
				Ms
			].join("|") + ")" + lg + ug + ")*", a$ = "\\d*(?:1st|2nd|3rd|(?![123])\\dth)(?=\\b|[A-Z_])", c$ = "\\d*(?:1ST|2ND|3RD|(?![123])\\dTH)(?=\\b|[a-z_])", fg = lg + ug + $$, o$ = "(?:" + [
				g$,
				Ns,
				Ms
			].join("|") + ")" + fg, u$ = "(?:" + [
				ng + wp + "?",
				wp,
				Ns,
				Ms,
				i$
			].join("|") + ")", l$ = RegExp(Rs, "g"), f$ = RegExp(wp, "g"), Us = RegExp(Os + "(?=" + Os + ")|" + u$ + fg, "g"), F$ = RegExp([
				Zr + "?" + gg + "+" + cg + "(?=" + [
					sg,
					Zr,
					"$"
				].join("|") + ")",
				n$ + "+" + og + "(?=" + [
					sg,
					Zr + ag,
					"$"
				].join("|") + ")",
				Zr + "?" + ag + "+" + cg,
				Zr + "+" + og,
				c$,
				a$,
				ig,
				o$
			].join("|"), "g"), A$ = RegExp("[" + $g + Cp + Zi + rg + "]"), E$ = /[a-z][A-Z]|[A-Z]{2}[a-z]|[0-9][a-zA-Z]|[a-zA-Z][0-9]|[^a-zA-Z0-9 ]/, I$ = [
				"Array",
				"Buffer",
				"DataView",
				"Date",
				"Error",
				"Float32Array",
				"Float64Array",
				"Function",
				"Int8Array",
				"Int16Array",
				"Int32Array",
				"Map",
				"Math",
				"Object",
				"Promise",
				"RegExp",
				"Set",
				"String",
				"Symbol",
				"TypeError",
				"Uint8Array",
				"Uint8ClampedArray",
				"Uint16Array",
				"Uint32Array",
				"WeakMap",
				"_",
				"clearTimeout",
				"isFinite",
				"parseInt",
				"setTimeout"
			], L$ = -1, Le = {};
			Le[ds] = Le[vs] = Le[ys] = Le[ms] = Le[_s] = Le[Ts] = Le[xs] = Le[Ss] = Le[bs] = !0, Le[V] = Le[H] = Le[fp] = Le[K] = Le[Xr] = Le[j] = Le[oe] = Le[cr] = Le[Ce] = Le[cp] = Le[Ar] = Le[op] = Le[ir] = Le[up] = Le[lp] = !1;
			var Ie = {};
			Ie[V] = Ie[H] = Ie[fp] = Ie[Xr] = Ie[K] = Ie[j] = Ie[ds] = Ie[vs] = Ie[ys] = Ie[ms] = Ie[_s] = Ie[Ce] = Ie[cp] = Ie[Ar] = Ie[op] = Ie[ir] = Ie[up] = Ie[Sp] = Ie[Ts] = Ie[xs] = Ie[Ss] = Ie[bs] = !0, Ie[oe] = Ie[cr] = Ie[lp] = !1;
			var D$ = {
				À: "A",
				Á: "A",
				Â: "A",
				Ã: "A",
				Ä: "A",
				Å: "A",
				à: "a",
				á: "a",
				â: "a",
				ã: "a",
				ä: "a",
				å: "a",
				Ç: "C",
				ç: "c",
				Ð: "D",
				ð: "d",
				È: "E",
				É: "E",
				Ê: "E",
				Ë: "E",
				è: "e",
				é: "e",
				ê: "e",
				ë: "e",
				Ì: "I",
				Í: "I",
				Î: "I",
				Ï: "I",
				ì: "i",
				í: "i",
				î: "i",
				ï: "i",
				Ñ: "N",
				ñ: "n",
				Ò: "O",
				Ó: "O",
				Ô: "O",
				Õ: "O",
				Ö: "O",
				Ø: "O",
				ò: "o",
				ó: "o",
				ô: "o",
				õ: "o",
				ö: "o",
				ø: "o",
				Ù: "U",
				Ú: "U",
				Û: "U",
				Ü: "U",
				ù: "u",
				ú: "u",
				û: "u",
				ü: "u",
				Ý: "Y",
				ý: "y",
				ÿ: "y",
				Æ: "Ae",
				æ: "ae",
				Þ: "Th",
				þ: "th",
				ß: "ss",
				Ā: "A",
				Ă: "A",
				Ą: "A",
				ā: "a",
				ă: "a",
				ą: "a",
				Ć: "C",
				Ĉ: "C",
				Ċ: "C",
				Č: "C",
				ć: "c",
				ĉ: "c",
				ċ: "c",
				č: "c",
				Ď: "D",
				Đ: "D",
				ď: "d",
				đ: "d",
				Ē: "E",
				Ĕ: "E",
				Ė: "E",
				Ę: "E",
				Ě: "E",
				ē: "e",
				ĕ: "e",
				ė: "e",
				ę: "e",
				ě: "e",
				Ĝ: "G",
				Ğ: "G",
				Ġ: "G",
				Ģ: "G",
				ĝ: "g",
				ğ: "g",
				ġ: "g",
				ģ: "g",
				Ĥ: "H",
				Ħ: "H",
				ĥ: "h",
				ħ: "h",
				Ĩ: "I",
				Ī: "I",
				Ĭ: "I",
				Į: "I",
				İ: "I",
				ĩ: "i",
				ī: "i",
				ĭ: "i",
				į: "i",
				ı: "i",
				Ĵ: "J",
				ĵ: "j",
				Ķ: "K",
				ķ: "k",
				ĸ: "k",
				Ĺ: "L",
				Ļ: "L",
				Ľ: "L",
				Ŀ: "L",
				Ł: "L",
				ĺ: "l",
				ļ: "l",
				ľ: "l",
				ŀ: "l",
				ł: "l",
				Ń: "N",
				Ņ: "N",
				Ň: "N",
				Ŋ: "N",
				ń: "n",
				ņ: "n",
				ň: "n",
				ŋ: "n",
				Ō: "O",
				Ŏ: "O",
				Ő: "O",
				ō: "o",
				ŏ: "o",
				ő: "o",
				Ŕ: "R",
				Ŗ: "R",
				Ř: "R",
				ŕ: "r",
				ŗ: "r",
				ř: "r",
				Ś: "S",
				Ŝ: "S",
				Ş: "S",
				Š: "S",
				ś: "s",
				ŝ: "s",
				ş: "s",
				š: "s",
				Ţ: "T",
				Ť: "T",
				Ŧ: "T",
				ţ: "t",
				ť: "t",
				ŧ: "t",
				Ũ: "U",
				Ū: "U",
				Ŭ: "U",
				Ů: "U",
				Ű: "U",
				Ų: "U",
				ũ: "u",
				ū: "u",
				ŭ: "u",
				ů: "u",
				ű: "u",
				ų: "u",
				Ŵ: "W",
				ŵ: "w",
				Ŷ: "Y",
				ŷ: "y",
				Ÿ: "Y",
				Ź: "Z",
				Ż: "Z",
				Ž: "Z",
				ź: "z",
				ż: "z",
				ž: "z",
				Ĳ: "IJ",
				ĳ: "ij",
				Œ: "Oe",
				œ: "oe",
				ŉ: "'n",
				ſ: "s"
			}, P$ = {
				"&": "&amp;",
				"<": "&lt;",
				">": "&gt;",
				"\"": "&quot;",
				"'": "&#39;"
			}, h$ = {
				"&amp;": "&",
				"&lt;": "<",
				"&gt;": ">",
				"&quot;": "\"",
				"&#39;": "'"
			}, d$ = {
				"\\": "\\",
				"'": "'",
				"\n": "n",
				"\r": "r",
				"\u2028": "u2028",
				"\u2029": "u2029"
			}, v$ = parseFloat, y$ = parseInt, Fg = typeof global == "object" && global && global.Object === Object && global, m$ = typeof self == "object" && self && self.Object === Object && self, _e = Fg || m$ || Function("return this")(), Bs = typeof e == "object" && e && !e.nodeType && e, Hr = Bs && typeof r == "object" && r && !r.nodeType && r, Ag = Hr && Hr.exports === Bs, Hs = Ag && Fg.process, Ze = (function() {
				try {
					return Hr && Hr.require && Hr.require("util").types || Hs && Hs.binding && Hs.binding("util");
				} catch {}
			})(), Eg = Ze && Ze.isArrayBuffer, Ig = Ze && Ze.isDate, Lg = Ze && Ze.isMap, Dg = Ze && Ze.isRegExp, Pg = Ze && Ze.isSet, hg = Ze && Ze.isTypedArray;
			function Qe(x, w, C) {
				switch (C.length) {
					case 0: return x.call(w);
					case 1: return x.call(w, C[0]);
					case 2: return x.call(w, C[0], C[1]);
					case 3: return x.call(w, C[0], C[1], C[2]);
				}
				return x.apply(w, C);
			}
			function _$(x, w, C, q) {
				for (var ee = -1, le = x == null ? 0 : x.length; ++ee < le;) {
					var ye = x[ee];
					w(q, ye, C(ye), x);
				}
				return q;
			}
			function Ve(x, w) {
				for (var C = -1, q = x == null ? 0 : x.length; ++C < q && w(x[C], C, x) !== !1;);
				return x;
			}
			function T$(x, w) {
				for (var C = x == null ? 0 : x.length; C-- && w(x[C], C, x) !== !1;);
				return x;
			}
			function dg(x, w) {
				for (var C = -1, q = x == null ? 0 : x.length; ++C < q;) if (!w(x[C], C, x)) return !1;
				return !0;
			}
			function Tr(x, w) {
				for (var C = -1, q = x == null ? 0 : x.length, ee = 0, le = []; ++C < q;) {
					var ye = x[C];
					w(ye, C, x) && (le[ee++] = ye);
				}
				return le;
			}
			function Rp(x, w) {
				return !!(x != null && x.length) && Yr(x, w, 0) > -1;
			}
			function Ws(x, w, C) {
				for (var q = -1, ee = x == null ? 0 : x.length; ++q < ee;) if (C(w, x[q])) return !0;
				return !1;
			}
			function De(x, w) {
				for (var C = -1, q = x == null ? 0 : x.length, ee = Array(q); ++C < q;) ee[C] = w(x[C], C, x);
				return ee;
			}
			function xr(x, w) {
				for (var C = -1, q = w.length, ee = x.length; ++C < q;) x[ee + C] = w[C];
				return x;
			}
			function zs(x, w, C, q) {
				var ee = -1, le = x == null ? 0 : x.length;
				for (q && le && (C = x[++ee]); ++ee < le;) C = w(C, x[ee], ee, x);
				return C;
			}
			function x$(x, w, C, q) {
				var ee = x == null ? 0 : x.length;
				for (q && ee && (C = x[--ee]); ee--;) C = w(C, x[ee], ee, x);
				return C;
			}
			function qs(x, w) {
				for (var C = -1, q = x == null ? 0 : x.length; ++C < q;) if (w(x[C], C, x)) return !0;
				return !1;
			}
			var S$ = Gs("length");
			function b$(x) {
				return x.split("");
			}
			function C$(x) {
				return x.match(Gn) || [];
			}
			function vg(x, w, C) {
				var q;
				return C(x, function(ee, le, ye) {
					if (w(ee, le, ye)) return q = le, !1;
				}), q;
			}
			function Op(x, w, C, q) {
				for (var ee = x.length, le = C + (q ? 1 : -1); q ? le-- : ++le < ee;) if (w(x[le], le, x)) return le;
				return -1;
			}
			function Yr(x, w, C) {
				return w === w ? G$(x, w, C) : Op(x, yg, C);
			}
			function w$(x, w, C, q) {
				for (var ee = C - 1, le = x.length; ++ee < le;) if (q(x[ee], w)) return ee;
				return -1;
			}
			function yg(x) {
				return x !== x;
			}
			function mg(x, w) {
				var C = x == null ? 0 : x.length;
				return C ? Vs(x, w) / C : Br;
			}
			function Gs(x) {
				return function(w) {
					return w == null ? p : w[x];
				};
			}
			function Qs(x) {
				return function(w) {
					return x == null ? p : x[w];
				};
			}
			function _g(x, w, C, q, ee) {
				return ee(x, function(le, ye, Ae) {
					C = q ? (q = !1, le) : w(C, le, ye, Ae);
				}), C;
			}
			function R$(x, w) {
				var C = x.length;
				for (x.sort(w); C--;) x[C] = x[C].value;
				return x;
			}
			function Vs(x, w) {
				for (var C, q = -1, ee = x.length; ++q < ee;) {
					var le = w(x[q]);
					le !== p && (C = C === p ? le : C + le);
				}
				return C;
			}
			function ks(x, w) {
				for (var C = -1, q = Array(x); ++C < x;) q[C] = w(C);
				return q;
			}
			function O$(x, w) {
				return De(w, function(C) {
					return [C, x[C]];
				});
			}
			function Tg(x) {
				return x && x.slice(0, Cg(x) + 1).replace(ws, "");
			}
			function ke(x) {
				return function(w) {
					return x(w);
				};
			}
			function Ks(x, w) {
				return De(w, function(C) {
					return x[C];
				});
			}
			function Fp(x, w) {
				return x.has(w);
			}
			function xg(x, w) {
				for (var C = -1, q = x.length; ++C < q && Yr(w, x[C], 0) > -1;);
				return C;
			}
			function Sg(x, w) {
				for (var C = x.length; C-- && Yr(w, x[C], 0) > -1;);
				return C;
			}
			function N$(x, w) {
				for (var C = x.length, q = 0; C--;) x[C] === w && ++q;
				return q;
			}
			var M$ = Qs(D$), U$ = Qs(P$);
			function B$(x) {
				return "\\" + d$[x];
			}
			function H$(x, w) {
				return x == null ? p : x[w];
			}
			function jr(x) {
				return A$.test(x);
			}
			function W$(x) {
				return E$.test(x);
			}
			function z$(x) {
				for (var w, C = []; !(w = x.next()).done;) C.push(w.value);
				return C;
			}
			function Js(x) {
				var w = -1, C = Array(x.size);
				return x.forEach(function(q, ee) {
					C[++w] = [ee, q];
				}), C;
			}
			function bg(x, w) {
				return function(C) {
					return x(w(C));
				};
			}
			function Sr(x, w) {
				for (var C = -1, q = x.length, ee = 0, le = []; ++C < q;) {
					var ye = x[C];
					(ye === w || ye === L) && (x[C] = L, le[ee++] = C);
				}
				return le;
			}
			function Np(x) {
				var w = -1, C = Array(x.size);
				return x.forEach(function(q) {
					C[++w] = q;
				}), C;
			}
			function q$(x) {
				var w = -1, C = Array(x.size);
				return x.forEach(function(q) {
					C[++w] = [q, q];
				}), C;
			}
			function G$(x, w, C) {
				for (var q = C - 1, ee = x.length; ++q < ee;) if (x[q] === w) return q;
				return -1;
			}
			function Q$(x, w, C) {
				for (var q = C + 1; q--;) if (x[q] === w) return q;
				return q;
			}
			function ep(x) {
				return jr(x) ? k$(x) : S$(x);
			}
			function gr(x) {
				return jr(x) ? K$(x) : b$(x);
			}
			function Cg(x) {
				for (var w = x.length; w-- && Hn.test(x.charAt(w)););
				return w;
			}
			var V$ = Qs(h$);
			function k$(x) {
				for (var w = Us.lastIndex = 0; Us.test(x);) ++w;
				return w;
			}
			function K$(x) {
				return x.match(Us) || [];
			}
			function J$(x) {
				return x.match(F$) || [];
			}
			var br = (function x(w) {
				w = w == null ? _e : br.defaults(_e.Object(), w, br.pick(_e, I$));
				var C = w.Array, q = w.Date, ee = w.Error, le = w.Function, ye = w.Math, Ae = w.Object, Xs = w.RegExp, X$ = w.String, Ye = w.TypeError, Mp = C.prototype, Z$ = le.prototype, rp = Ae.prototype, Up = w["__core-js_shared__"], Bp = Z$.toString, fe = rp.hasOwnProperty, Y$ = 0, wg = (function() {
					var g = /[^.]+$/.exec(Up && Up.keys && Up.keys.IE_PROTO || "");
					return g ? "Symbol(src)_1." + g : "";
				})(), Hp = rp.toString, j$ = Bp.call(Ae), ea = _e._, ra = Xs("^" + Bp.call(fe).replace(Cs, "\\$&").replace(/hasOwnProperty|(function).*?(?=\\\()| for .+?(?=\\\])/g, "$1.*?") + "$"), Wp = Ag ? w.Buffer : p, Cr = w.Symbol, zp = w.Uint8Array, Rg = Wp ? Wp.allocUnsafe : p, qp = bg(Ae.getPrototypeOf, Ae), Og = Ae.create, Ng = rp.propertyIsEnumerable, Gp = Mp.splice, Mg = Cr ? Cr.isConcatSpreadable : p, Ap = Cr ? Cr.iterator : p, Wr = Cr ? Cr.toStringTag : p, Qp = (function() {
					try {
						var g = Vr(Ae, "defineProperty");
						return g({}, "", {}), g;
					} catch {}
				})(), pa = w.clearTimeout !== _e.clearTimeout && w.clearTimeout, sa = q && q.now !== _e.Date.now && q.now, ia = w.setTimeout !== _e.setTimeout && w.setTimeout, Vp = ye.ceil, kp = ye.floor, Zs = Ae.getOwnPropertySymbols, ga = Wp ? Wp.isBuffer : p, Ug = w.isFinite, ta = Mp.join, na = bg(Ae.keys, Ae), me = ye.max, we = ye.min, $a = q.now, aa = w.parseInt, Bg = ye.random, ca = Mp.reverse, Ys = Vr(w, "DataView"), Ep = Vr(w, "Map"), js = Vr(w, "Promise"), pp = Vr(w, "Set"), Ip = Vr(w, "WeakMap"), Lp = Vr(Ae, "create"), Kp = Ip && new Ip(), sp = {}, oa = kr(Ys), ua = kr(Ep), la = kr(js), fa = kr(pp), Fa = kr(Ip), Jp = Cr ? Cr.prototype : p, Dp = Jp ? Jp.valueOf : p, Hg = Jp ? Jp.toString : p;
				function D(g) {
					if (he(g) && !pe(g) && !(g instanceof $e)) {
						if (g instanceof je) return g;
						if (fe.call(g, "__wrapped__")) return zt(g);
					}
					return new je(g);
				}
				var ip = (function() {
					function g() {}
					return function(t) {
						if (!Pe(t)) return {};
						if (Og) return Og(t);
						g.prototype = t;
						var o = new g();
						return g.prototype = p, o;
					};
				})();
				function Xp() {}
				function je(g, t) {
					this.__wrapped__ = g, this.__actions__ = [], this.__chain__ = !!t, this.__index__ = 0, this.__values__ = p;
				}
				D.templateSettings = {
					escape: Rn,
					evaluate: On,
					interpolate: Ki,
					variable: "",
					imports: { _: D }
				}, D.prototype = Xp.prototype, D.prototype.constructor = D, je.prototype = ip(Xp.prototype), je.prototype.constructor = je;
				function $e(g) {
					this.__wrapped__ = g, this.__actions__ = [], this.__dir__ = 1, this.__filtered__ = !1, this.__iteratees__ = [], this.__takeCount__ = Ge, this.__views__ = [];
				}
				function Aa() {
					var g = new $e(this.__wrapped__);
					return g.__actions__ = Be(this.__actions__), g.__dir__ = this.__dir__, g.__filtered__ = this.__filtered__, g.__iteratees__ = Be(this.__iteratees__), g.__takeCount__ = this.__takeCount__, g.__views__ = Be(this.__views__), g;
				}
				function Ea() {
					if (this.__filtered__) {
						var g = new $e(this);
						g.__dir__ = -1, g.__filtered__ = !0;
					} else g = this.clone(), g.__dir__ *= -1;
					return g;
				}
				function Ia() {
					var g = this.__wrapped__.value(), t = this.__dir__, o = pe(g), A = t < 0, I = o ? g.length : 0, P = Sc(0, I, this.__views__), v = P.start, _ = P.end, S = _ - v, N = A ? _ : v - 1, R = this.__iteratees__, B = R.length, z = 0, G = we(S, this.__takeCount__);
					if (!o || !A && I == S && G == S) return ot(g, this.__actions__);
					var J = [];
					e: for (; S-- && z < G;) {
						N += t;
						for (var re = -1, X = g[N]; ++re < B;) {
							var Ee = R[re], ae = Ee.iteratee, Ue = Ee.type, fr = ae(X);
							if (Ue == Is) X = fr;
							else if (!fr) {
								if (Ue == qe) continue e;
								break e;
							}
						}
						J[z++] = X;
					}
					return J;
				}
				$e.prototype = ip(Xp.prototype), $e.prototype.constructor = $e;
				function zr(g) {
					var t = -1, o = g == null ? 0 : g.length;
					for (this.clear(); ++t < o;) {
						var A = g[t];
						this.set(A[0], A[1]);
					}
				}
				function La() {
					this.__data__ = Lp ? Lp(null) : {}, this.size = 0;
				}
				function Da(g) {
					var t = this.has(g) && delete this.__data__[g];
					return this.size -= t ? 1 : 0, t;
				}
				function Pa(g) {
					var t = this.__data__;
					if (Lp) {
						var o = t[g];
						return o === f ? p : o;
					}
					return fe.call(t, g) ? t[g] : p;
				}
				function ha(g) {
					var t = this.__data__;
					return Lp ? t[g] !== p : fe.call(t, g);
				}
				function da(g, t) {
					var o = this.__data__;
					return this.size += this.has(g) ? 0 : 1, o[g] = Lp && t === p ? f : t, this;
				}
				zr.prototype.clear = La, zr.prototype.delete = Da, zr.prototype.get = Pa, zr.prototype.has = ha, zr.prototype.set = da;
				function Er(g) {
					var t = -1, o = g == null ? 0 : g.length;
					for (this.clear(); ++t < o;) {
						var A = g[t];
						this.set(A[0], A[1]);
					}
				}
				function va() {
					this.__data__ = [], this.size = 0;
				}
				function ya(g) {
					var t = this.__data__, o = Zp(t, g);
					return o < 0 ? !1 : (o == t.length - 1 ? t.pop() : Gp.call(t, o, 1), --this.size, !0);
				}
				function ma(g) {
					var t = this.__data__, o = Zp(t, g);
					return o < 0 ? p : t[o][1];
				}
				function _a(g) {
					return Zp(this.__data__, g) > -1;
				}
				function Ta(g, t) {
					var o = this.__data__, A = Zp(o, g);
					return A < 0 ? (++this.size, o.push([g, t])) : o[A][1] = t, this;
				}
				Er.prototype.clear = va, Er.prototype.delete = ya, Er.prototype.get = ma, Er.prototype.has = _a, Er.prototype.set = Ta;
				function Ir(g) {
					var t = -1, o = g == null ? 0 : g.length;
					for (this.clear(); ++t < o;) {
						var A = g[t];
						this.set(A[0], A[1]);
					}
				}
				function xa() {
					this.size = 0, this.__data__ = {
						hash: new zr(),
						map: new (Ep || Er)(),
						string: new zr()
					};
				}
				function Sa(g) {
					var t = as(this, g).delete(g);
					return this.size -= t ? 1 : 0, t;
				}
				function ba(g) {
					return as(this, g).get(g);
				}
				function Ca(g) {
					return as(this, g).has(g);
				}
				function wa(g, t) {
					var o = as(this, g), A = o.size;
					return o.set(g, t), this.size += o.size == A ? 0 : 1, this;
				}
				Ir.prototype.clear = xa, Ir.prototype.delete = Sa, Ir.prototype.get = ba, Ir.prototype.has = Ca, Ir.prototype.set = wa;
				function qr(g) {
					var t = -1, o = g == null ? 0 : g.length;
					for (this.__data__ = new Ir(); ++t < o;) this.add(g[t]);
				}
				function Ra(g) {
					return this.__data__.set(g, f), this;
				}
				function Oa(g) {
					return this.__data__.has(g);
				}
				qr.prototype.add = qr.prototype.push = Ra, qr.prototype.has = Oa;
				function tr(g) {
					var t = this.__data__ = new Er(g);
					this.size = t.size;
				}
				function Na() {
					this.__data__ = new Er(), this.size = 0;
				}
				function Ma(g) {
					var t = this.__data__, o = t.delete(g);
					return this.size = t.size, o;
				}
				function Ua(g) {
					return this.__data__.get(g);
				}
				function Ba(g) {
					return this.__data__.has(g);
				}
				function Ha(g, t) {
					var o = this.__data__;
					if (o instanceof Er) {
						var A = o.__data__;
						if (!Ep || A.length < n - 1) return A.push([g, t]), this.size = ++o.size, this;
						o = this.__data__ = new Ir(A);
					}
					return o.set(g, t), this.size = o.size, this;
				}
				tr.prototype.clear = Na, tr.prototype.delete = Ma, tr.prototype.get = Ua, tr.prototype.has = Ba, tr.prototype.set = Ha;
				function Wg(g, t) {
					var o = pe(g), A = !o && Kr(g), I = !o && !A && Mr(g), P = !o && !A && !I && $p(g), v = o || A || I || P, _ = v ? ks(g.length, X$) : [], S = _.length;
					for (var N in g) (t || fe.call(g, N)) && !(v && (N == "length" || I && (N == "offset" || N == "parent") || P && (N == "buffer" || N == "byteLength" || N == "byteOffset") || Pr(N, S))) && _.push(N);
					return _;
				}
				function zg(g) {
					var t = g.length;
					return t ? g[ci(0, t - 1)] : p;
				}
				function Wa(g, t) {
					return cs(Be(g), Gr(t, 0, g.length));
				}
				function za(g) {
					return cs(Be(g));
				}
				function ei(g, t, o) {
					(o !== p && !$r(g[t], o) || o === p && !(t in g)) && or(g, t, o);
				}
				function Pp(g, t, o) {
					var A = g[t];
					(!(fe.call(g, t) && $r(A, o)) || o === p && !(t in g)) && or(g, t, o);
				}
				function Zp(g, t) {
					for (var o = g.length; o--;) if ($r(g[o][0], t)) return o;
					return -1;
				}
				function qa(g, t, o, A) {
					return wr(g, function(I, P, v) {
						t(A, I, o(I), v);
					}), A;
				}
				function qg(g, t) {
					return g && lr(t, Te(t), g);
				}
				function Ga(g, t) {
					return g && lr(t, We(t), g);
				}
				function or(g, t, o) {
					t == "__proto__" && Qp ? Qp(g, t, {
						configurable: !0,
						enumerable: !0,
						value: o,
						writable: !0
					}) : g[t] = o;
				}
				function ri(g, t) {
					for (var o = -1, A = t.length, I = C(A), P = g == null; ++o < A;) I[o] = P ? p : Ni(g, t[o]);
					return I;
				}
				function Gr(g, t, o) {
					return g === g && (o !== p && (g = g <= o ? g : o), t !== p && (g = g >= t ? g : t)), g;
				}
				function er(g, t, o, A, I, P) {
					var v, _ = t & h, S = t & y, N = t & T;
					if (o && (v = I ? o(g, A, I, P) : o(g)), v !== p) return v;
					if (!Pe(g)) return g;
					var R = pe(g);
					if (R) {
						if (v = Cc(g), !_) return Be(g, v);
					} else {
						var B = Re(g), z = B == cr || B == _r;
						if (Mr(g)) return ft(g, _);
						if (B == Ar || B == V || z && !I) {
							if (v = S || z ? {} : wt(g), !_) return S ? Pc(g, Ga(v, g)) : Dc(g, qg(v, g));
						} else {
							if (!Ie[B]) return I ? g : {};
							v = wc(g, B, _);
						}
					}
					P || (P = new tr());
					var G = P.get(g);
					if (G) return G;
					P.set(g, v), an(g) ? g.forEach(function(re) {
						v.add(er(re, t, o, re, g, P));
					}) : nn(g) && g.forEach(function(re, X) {
						v.set(X, er(re, t, o, X, g, P));
					});
					var J = R ? p : (N ? S ? Pi : Di : S ? We : Te)(g);
					return Ve(J || g, function(re, X) {
						J && (X = re, re = g[X]), Pp(v, X, er(re, t, o, X, g, P));
					}), v;
				}
				function Qa(g) {
					var t = Te(g);
					return function(o) {
						return Gg(o, g, t);
					};
				}
				function Gg(g, t, o) {
					var A = o.length;
					if (g == null) return !A;
					for (g = Ae(g); A--;) {
						var I = o[A], P = t[I], v = g[I];
						if (v === p && !(I in g) || !P(v)) return !1;
					}
					return !0;
				}
				function Qg(g, t, o) {
					if (typeof g != "function") throw new Ye(F);
					return Tp(function() {
						g.apply(p, o);
					}, t);
				}
				function hp(g, t, o, A) {
					var I = -1, P = Rp, v = !0, _ = g.length, S = [], N = t.length;
					if (!_) return S;
					o && (t = De(t, ke(o))), A ? (P = Ws, v = !1) : t.length >= n && (P = Fp, v = !1, t = new qr(t));
					e: for (; ++I < _;) {
						var R = g[I], B = o == null ? R : o(R);
						if (R = A || R !== 0 ? R : 0, v && B === B) {
							for (var z = N; z--;) if (t[z] === B) continue e;
							S.push(R);
						} else P(t, B, A) || S.push(R);
					}
					return S;
				}
				var wr = Lt(ur), Vg = Lt(si, !0);
				function Va(g, t) {
					var o = !0;
					return wr(g, function(A, I, P) {
						return o = !!t(A, I, P), o;
					}), o;
				}
				function Yp(g, t, o) {
					for (var A = -1, I = g.length; ++A < I;) {
						var P = g[A], v = t(P);
						if (v != null && (_ === p ? v === v && !Je(v) : o(v, _))) var _ = v, S = P;
					}
					return S;
				}
				function ka(g, t, o, A) {
					var I = g.length;
					for (o = se(o), o < 0 && (o = -o > I ? 0 : I + o), A = A === p || A > I ? I : se(A), A < 0 && (A += I), A = o > A ? 0 : on(A); o < A;) g[o++] = t;
					return g;
				}
				function kg(g, t) {
					var o = [];
					return wr(g, function(A, I, P) {
						t(A, I, P) && o.push(A);
					}), o;
				}
				function xe(g, t, o, A, I) {
					var P = -1, v = g.length;
					for (o || (o = Oc), I || (I = []); ++P < v;) {
						var _ = g[P];
						t > 0 && o(_) ? t > 1 ? xe(_, t - 1, o, A, I) : xr(I, _) : A || (I[I.length] = _);
					}
					return I;
				}
				var pi = Dt(), Kg = Dt(!0);
				function ur(g, t) {
					return g && pi(g, t, Te);
				}
				function si(g, t) {
					return g && Kg(g, t, Te);
				}
				function jp(g, t) {
					return Tr(t, function(o) {
						return hr(g[o]);
					});
				}
				function Qr(g, t) {
					t = Or(t, g);
					for (var o = 0, A = t.length; g != null && o < A;) g = g[nr(t[o++])];
					return o && o == A ? g : p;
				}
				function Jg(g, t, o) {
					var A = t(g);
					return pe(g) ? A : xr(A, o(g));
				}
				function Ne(g) {
					return g == null ? g === p ? _n : yn : Wr && Wr in Ae(g) ? xc(g) : zc(g);
				}
				function ii(g, t) {
					return g > t;
				}
				function Ka(g, t) {
					return g != null && fe.call(g, t);
				}
				function Ja(g, t) {
					return g != null && t in Ae(g);
				}
				function Xa(g, t, o) {
					return g >= we(t, o) && g < me(t, o);
				}
				function gi(g, t, o) {
					for (var A = o ? Ws : Rp, I = g[0].length, P = g.length, v = P, _ = C(P), S = Infinity, N = []; v--;) {
						var R = g[v];
						v && t && (R = De(R, ke(t))), S = we(R.length, S), _[v] = !o && (t || I >= 120 && R.length >= 120) ? new qr(v && R) : p;
					}
					R = g[0];
					var B = -1, z = _[0];
					e: for (; ++B < I && N.length < S;) {
						var G = R[B], J = t ? t(G) : G;
						if (G = o || G !== 0 ? G : 0, !(z ? Fp(z, J) : A(N, J, o))) {
							for (v = P; --v;) {
								var re = _[v];
								if (!(re ? Fp(re, J) : A(g[v], J, o))) continue e;
							}
							z && z.push(J), N.push(G);
						}
					}
					return N;
				}
				function Za(g, t, o, A) {
					return ur(g, function(I, P, v) {
						t(A, o(I), P, v);
					}), A;
				}
				function dp(g, t, o) {
					t = Or(t, g), g = Mt(g, t);
					var A = g == null ? g : g[nr(pr(t))];
					return A == null ? p : Qe(A, g, o);
				}
				function Xg(g) {
					return he(g) && Ne(g) == V;
				}
				function Ya(g) {
					return he(g) && Ne(g) == fp;
				}
				function ja(g) {
					return he(g) && Ne(g) == j;
				}
				function vp(g, t, o, A, I) {
					return g === t ? !0 : g == null || t == null || !he(g) && !he(t) ? g !== g && t !== t : ec(g, t, o, A, vp, I);
				}
				function ec(g, t, o, A, I, P) {
					var v = pe(g), _ = pe(t), S = v ? H : Re(g), N = _ ? H : Re(t);
					S = S == V ? Ar : S, N = N == V ? Ar : N;
					var R = S == Ar, B = N == Ar, z = S == N;
					if (z && Mr(g)) {
						if (!Mr(t)) return !1;
						v = !0, R = !1;
					}
					if (z && !R) return P || (P = new tr()), v || $p(g) ? St(g, t, o, A, I, P) : _c(g, t, S, o, A, I, P);
					if (!(o & m)) {
						var G = R && fe.call(g, "__wrapped__"), J = B && fe.call(t, "__wrapped__");
						if (G || J) {
							var re = G ? g.value() : g, X = J ? t.value() : t;
							return P || (P = new tr()), I(re, X, o, A, P);
						}
					}
					return z ? (P || (P = new tr()), Tc(g, t, o, A, I, P)) : !1;
				}
				function rc(g) {
					return he(g) && Re(g) == Ce;
				}
				function ti(g, t, o, A) {
					var I = o.length, P = I, v = !A;
					if (g == null) return !P;
					for (g = Ae(g); I--;) {
						var _ = o[I];
						if (v && _[2] ? _[1] !== g[_[0]] : !(_[0] in g)) return !1;
					}
					for (; ++I < P;) {
						_ = o[I];
						var S = _[0], N = g[S], R = _[1];
						if (v && _[2]) {
							if (N === p && !(S in g)) return !1;
						} else {
							var B = new tr();
							if (A) var z = A(N, R, S, g, t, B);
							if (!(z === p ? vp(R, N, 3, A, B) : z)) return !1;
						}
					}
					return !0;
				}
				function Zg(g) {
					return !Pe(g) || Mc(g) ? !1 : (hr(g) ? ra : Jn).test(kr(g));
				}
				function pc(g) {
					return he(g) && Ne(g) == op;
				}
				function sc(g) {
					return he(g) && Re(g) == ir;
				}
				function ic(g) {
					return he(g) && As(g.length) && !!Le[Ne(g)];
				}
				function Yg(g) {
					return typeof g == "function" ? g : g == null ? ze : typeof g == "object" ? pe(g) ? pt(g[0], g[1]) : et(g) : dn(g);
				}
				function ni(g) {
					if (!_p(g)) return na(g);
					var t = [];
					for (var o in Ae(g)) fe.call(g, o) && o != "constructor" && t.push(o);
					return t;
				}
				function gc(g) {
					if (!Pe(g)) return Wc(g);
					var t = _p(g), o = [];
					for (var A in g) A == "constructor" && (t || !fe.call(g, A)) || o.push(A);
					return o;
				}
				function $i(g, t) {
					return g < t;
				}
				function jg(g, t) {
					var o = -1, A = He(g) ? C(g.length) : [];
					return wr(g, function(I, P, v) {
						A[++o] = t(I, P, v);
					}), A;
				}
				function et(g) {
					var t = di(g);
					return t.length == 1 && t[0][2] ? Ot(t[0][0], t[0][1]) : function(o) {
						return o === g || ti(o, g, t);
					};
				}
				function pt(g, t) {
					return yi(g) && Rt(t) ? Ot(nr(g), t) : function(o) {
						var A = Ni(o, g);
						return A === p && A === t ? Mi(o, g) : vp(t, A, 3);
					};
				}
				function es(g, t, o, A, I) {
					g !== t && pi(t, function(P, v) {
						if (I || (I = new tr()), Pe(P)) tc(g, t, v, o, es, A, I);
						else {
							var _ = A ? A(_i(g, v), P, v + "", g, t, I) : p;
							_ === p && (_ = P), ei(g, v, _);
						}
					}, We);
				}
				function tc(g, t, o, A, I, P, v) {
					var _ = _i(g, o), S = _i(t, o), N = v.get(S);
					if (N) {
						ei(g, o, N);
						return;
					}
					var R = P ? P(_, S, o + "", g, t, v) : p, B = R === p;
					if (B) {
						var z = pe(S), G = !z && Mr(S), J = !z && !G && $p(S);
						R = S, z || G || J ? pe(_) ? R = _ : de(_) ? R = Be(_) : G ? (B = !1, R = ft(S, !0)) : J ? (B = !1, R = Ft(S, !0)) : R = [] : xp(S) || Kr(S) ? (R = _, Kr(_) ? R = un(_) : (!Pe(_) || hr(_)) && (R = wt(S))) : B = !1;
					}
					B && (v.set(S, R), I(R, S, A, P, v), v.delete(S)), ei(g, o, R);
				}
				function st(g, t) {
					var o = g.length;
					if (o) return t += t < 0 ? o : 0, Pr(t, o) ? g[t] : p;
				}
				function it(g, t, o) {
					t.length ? t = De(t, function(I) {
						return pe(I) ? function(P) {
							return Qr(P, I.length === 1 ? I[0] : I);
						} : I;
					}) : t = [ze];
					var A = -1;
					return t = De(t, ke(Y())), R$(jg(g, function(I, P, v) {
						return {
							criteria: De(t, function(_) {
								return _(I);
							}),
							index: ++A,
							value: I
						};
					}), function(I, P) {
						return Lc(I, P, o);
					});
				}
				function nc(g, t) {
					return gt(g, t, function(o, A) {
						return Mi(g, A);
					});
				}
				function gt(g, t, o) {
					for (var A = -1, I = t.length, P = {}; ++A < I;) {
						var v = t[A], _ = Qr(g, v);
						o(_, v) && yp(P, Or(v, g), _);
					}
					return P;
				}
				function $c(g) {
					return function(t) {
						return Qr(t, g);
					};
				}
				function ai(g, t, o, A) {
					var I = A ? w$ : Yr, P = -1, v = t.length, _ = g;
					for (g === t && (t = Be(t)), o && (_ = De(g, ke(o))); ++P < v;) for (var S = 0, N = t[P], R = o ? o(N) : N; (S = I(_, R, S, A)) > -1;) _ !== g && Gp.call(_, S, 1), Gp.call(g, S, 1);
					return g;
				}
				function tt(g, t) {
					for (var o = g ? t.length : 0, A = o - 1; o--;) {
						var I = t[o];
						if (o == A || I !== P) {
							var P = I;
							Pr(I) ? Gp.call(g, I, 1) : li(g, I);
						}
					}
					return g;
				}
				function ci(g, t) {
					return g + kp(Bg() * (t - g + 1));
				}
				function ac(g, t, o, A) {
					for (var I = -1, P = me(Vp((t - g) / (o || 1)), 0), v = C(P); P--;) v[A ? P : ++I] = g, g += o;
					return v;
				}
				function oi(g, t) {
					var o = "";
					if (!g || t < 1 || t > mr) return o;
					do
						t % 2 && (o += g), t = kp(t / 2), t && (g += g);
					while (t);
					return o;
				}
				function ge(g, t) {
					return Ti(Nt(g, t, ze), g + "");
				}
				function cc(g) {
					return zg(ap(g));
				}
				function oc(g, t) {
					var o = ap(g);
					return cs(o, Gr(t, 0, o.length));
				}
				function yp(g, t, o, A) {
					if (!Pe(g)) return g;
					t = Or(t, g);
					for (var I = -1, P = t.length, v = P - 1, _ = g; _ != null && ++I < P;) {
						var S = nr(t[I]), N = o;
						if (S === "__proto__" || S === "constructor" || S === "prototype") return g;
						if (I != v) {
							var R = _[S];
							N = A ? A(R, S, _) : p, N === p && (N = Pe(R) ? R : Pr(t[I + 1]) ? [] : {});
						}
						Pp(_, S, N), _ = _[S];
					}
					return g;
				}
				var nt = Kp ? function(g, t) {
					return Kp.set(g, t), g;
				} : ze, uc = Qp ? function(g, t) {
					return Qp(g, "toString", {
						configurable: !0,
						enumerable: !1,
						value: Bi(t),
						writable: !0
					});
				} : ze;
				function lc(g) {
					return cs(ap(g));
				}
				function rr(g, t, o) {
					var A = -1, I = g.length;
					t < 0 && (t = -t > I ? 0 : I + t), o = o > I ? I : o, o < 0 && (o += I), I = t > o ? 0 : o - t >>> 0, t >>>= 0;
					for (var P = C(I); ++A < I;) P[A] = g[A + t];
					return P;
				}
				function fc(g, t) {
					var o;
					return wr(g, function(A, I, P) {
						return o = t(A, I, P), !o;
					}), !!o;
				}
				function rs(g, t, o) {
					var A = 0, I = g == null ? A : g.length;
					if (typeof t == "number" && t === t && I <= hs) {
						for (; A < I;) {
							var P = A + I >>> 1, v = g[P];
							v !== null && !Je(v) && (o ? v <= t : v < t) ? A = P + 1 : I = P;
						}
						return I;
					}
					return ui(g, t, ze, o);
				}
				function ui(g, t, o, A) {
					var I = 0, P = g == null ? 0 : g.length;
					if (P === 0) return 0;
					t = o(t);
					for (var v = t !== t, _ = t === null, S = Je(t), N = t === p; I < P;) {
						var R = kp((I + P) / 2), B = o(g[R]), z = B !== p, G = B === null, J = B === B, re = Je(B);
						if (v) var X = A || J;
						else N ? X = J && (A || z) : _ ? X = J && z && (A || !G) : S ? X = J && z && !G && (A || !re) : G || re ? X = !1 : X = A ? B <= t : B < t;
						X ? I = R + 1 : P = R;
					}
					return we(P, Ps);
				}
				function $t(g, t) {
					for (var o = -1, A = g.length, I = 0, P = []; ++o < A;) {
						var v = g[o], _ = t ? t(v) : v;
						if (!o || !$r(_, S)) {
							var S = _;
							P[I++] = v === 0 ? 0 : v;
						}
					}
					return P;
				}
				function at(g) {
					return typeof g == "number" ? g : Je(g) ? Br : +g;
				}
				function Ke(g) {
					if (typeof g == "string") return g;
					if (pe(g)) return De(g, Ke) + "";
					if (Je(g)) return Hg ? Hg.call(g) : "";
					var t = g + "";
					return t == "0" && 1 / g == -Infinity ? "-0" : t;
				}
				function Rr(g, t, o) {
					var A = -1, I = Rp, P = g.length, v = !0, _ = [], S = _;
					if (o) v = !1, I = Ws;
					else if (P >= n) {
						var N = t ? null : yc(g);
						if (N) return Np(N);
						v = !1, I = Fp, S = new qr();
					} else S = t ? [] : _;
					e: for (; ++A < P;) {
						var R = g[A], B = t ? t(R) : R;
						if (R = o || R !== 0 ? R : 0, v && B === B) {
							for (var z = S.length; z--;) if (S[z] === B) continue e;
							t && S.push(B), _.push(R);
						} else I(S, B, o) || (S !== _ && S.push(B), _.push(R));
					}
					return _;
				}
				function li(g, t) {
					t = Or(t, g);
					var o = -1, A = t.length;
					if (!A) return !0;
					for (; ++o < A;) {
						var I = nr(t[o]);
						if (I === "__proto__" && !fe.call(g, "__proto__") || (I === "constructor" || I === "prototype") && o < A - 1) return !1;
					}
					var P = Mt(g, t);
					return P == null || delete P[nr(pr(t))];
				}
				function ct(g, t, o, A) {
					return yp(g, t, o(Qr(g, t)), A);
				}
				function ps(g, t, o, A) {
					for (var I = g.length, P = A ? I : -1; (A ? P-- : ++P < I) && t(g[P], P, g););
					return o ? rr(g, A ? 0 : P, A ? P + 1 : I) : rr(g, A ? P + 1 : 0, A ? I : P);
				}
				function ot(g, t) {
					var o = g;
					return o instanceof $e && (o = o.value()), zs(t, function(A, I) {
						return I.func.apply(I.thisArg, xr([A], I.args));
					}, o);
				}
				function fi(g, t, o) {
					var A = g.length;
					if (A < 2) return A ? Rr(g[0]) : [];
					for (var I = -1, P = C(A); ++I < A;) for (var v = g[I], _ = -1; ++_ < A;) _ != I && (P[I] = hp(P[I] || v, g[_], t, o));
					return Rr(xe(P, 1), t, o);
				}
				function ut(g, t, o) {
					for (var A = -1, I = g.length, P = t.length, v = {}; ++A < I;) {
						var _ = A < P ? t[A] : p;
						o(v, g[A], _);
					}
					return v;
				}
				function Fi(g) {
					return de(g) ? g : [];
				}
				function Ai(g) {
					return typeof g == "function" ? g : ze;
				}
				function Or(g, t) {
					return pe(g) ? g : yi(g, t) ? [g] : Wt(Fe(g));
				}
				var Fc = ge;
				function Nr(g, t, o) {
					var A = g.length;
					return o = o === p ? A : o, !t && o >= A ? g : rr(g, t, o);
				}
				var lt = pa || function(g) {
					return _e.clearTimeout(g);
				};
				function ft(g, t) {
					if (t) return g.slice();
					var o = g.length, A = Rg ? Rg(o) : new g.constructor(o);
					return g.copy(A), A;
				}
				function Ei(g) {
					var t = new g.constructor(g.byteLength);
					return new zp(t).set(new zp(g)), t;
				}
				function Ac(g, t) {
					var o = t ? Ei(g.buffer) : g.buffer;
					return new g.constructor(o, g.byteOffset, g.byteLength);
				}
				function Ec(g) {
					var t = new g.constructor(g.source, Xi.exec(g));
					return t.lastIndex = g.lastIndex, t;
				}
				function Ic(g) {
					return Dp ? Ae(Dp.call(g)) : {};
				}
				function Ft(g, t) {
					var o = t ? Ei(g.buffer) : g.buffer;
					return new g.constructor(o, g.byteOffset, g.length);
				}
				function At(g, t) {
					if (g !== t) {
						var o = g !== p, A = g === null, I = g === g, P = Je(g), v = t !== p, _ = t === null, S = t === t, N = Je(t);
						if (!_ && !N && !P && g > t || P && v && S && !_ && !N || A && v && S || !o && S || !I) return 1;
						if (!A && !P && !N && g < t || N && o && I && !A && !P || _ && o && I || !v && I || !S) return -1;
					}
					return 0;
				}
				function Lc(g, t, o) {
					for (var A = -1, I = g.criteria, P = t.criteria, v = I.length, _ = o.length; ++A < v;) {
						var S = At(I[A], P[A]);
						if (S) return A >= _ ? S : S * (o[A] == "desc" ? -1 : 1);
					}
					return g.index - t.index;
				}
				function Et(g, t, o, A) {
					for (var I = -1, P = g.length, v = o.length, _ = -1, S = t.length, N = me(P - v, 0), R = C(S + N), B = !A; ++_ < S;) R[_] = t[_];
					for (; ++I < v;) (B || I < P) && (R[o[I]] = g[I]);
					for (; N--;) R[_++] = g[I++];
					return R;
				}
				function It(g, t, o, A) {
					for (var I = -1, P = g.length, v = -1, _ = o.length, S = -1, N = t.length, R = me(P - _, 0), B = C(R + N), z = !A; ++I < R;) B[I] = g[I];
					for (var G = I; ++S < N;) B[G + S] = t[S];
					for (; ++v < _;) (z || I < P) && (B[G + o[v]] = g[I++]);
					return B;
				}
				function Be(g, t) {
					var o = -1, A = g.length;
					for (t || (t = C(A)); ++o < A;) t[o] = g[o];
					return t;
				}
				function lr(g, t, o, A) {
					var I = !o;
					o || (o = {});
					for (var P = -1, v = t.length; ++P < v;) {
						var _ = t[P], S = A ? A(o[_], g[_], _, o, g) : p;
						S === p && (S = g[_]), I ? or(o, _, S) : Pp(o, _, S);
					}
					return o;
				}
				function Dc(g, t) {
					return lr(g, vi(g), t);
				}
				function Pc(g, t) {
					return lr(g, bt(g), t);
				}
				function ss(g, t) {
					return function(o, A) {
						var I = pe(o) ? _$ : qa, P = t ? t() : {};
						return I(o, g, Y(A, 2), P);
					};
				}
				function gp(g) {
					return ge(function(t, o) {
						var A = -1, I = o.length, P = I > 1 ? o[I - 1] : p, v = I > 2 ? o[2] : p;
						for (P = g.length > 3 && typeof P == "function" ? (I--, P) : p, v && Me(o[0], o[1], v) && (P = I < 3 ? p : P, I = 1), t = Ae(t); ++A < I;) {
							var _ = o[A];
							_ && g(t, _, A, P);
						}
						return t;
					});
				}
				function Lt(g, t) {
					return function(o, A) {
						if (o == null) return o;
						if (!He(o)) return g(o, A);
						for (var I = o.length, P = t ? I : -1, v = Ae(o); (t ? P-- : ++P < I) && A(v[P], P, v) !== !1;);
						return o;
					};
				}
				function Dt(g) {
					return function(t, o, A) {
						for (var I = -1, P = Ae(t), v = A(t), _ = v.length; _--;) {
							var S = v[g ? _ : ++I];
							if (o(P[S], S, P) === !1) break;
						}
						return t;
					};
				}
				function hc(g, t, o) {
					var A = t & M, I = mp(g);
					function P() {
						return (this && this !== _e && this instanceof P ? I : g).apply(A ? o : this, arguments);
					}
					return P;
				}
				function Pt(g) {
					return function(t) {
						t = Fe(t);
						var o = jr(t) ? gr(t) : p, A = o ? o[0] : t.charAt(0), I = o ? Nr(o, 1).join("") : t.slice(1);
						return A[g]() + I;
					};
				}
				function tp(g) {
					return function(t) {
						return zs(Pn(Dn(t).replace(l$, "")), g, "");
					};
				}
				function mp(g) {
					return function() {
						var t = arguments;
						switch (t.length) {
							case 0: return new g();
							case 1: return new g(t[0]);
							case 2: return new g(t[0], t[1]);
							case 3: return new g(t[0], t[1], t[2]);
							case 4: return new g(t[0], t[1], t[2], t[3]);
							case 5: return new g(t[0], t[1], t[2], t[3], t[4]);
							case 6: return new g(t[0], t[1], t[2], t[3], t[4], t[5]);
							case 7: return new g(t[0], t[1], t[2], t[3], t[4], t[5], t[6]);
						}
						var o = ip(g.prototype), A = g.apply(o, t);
						return Pe(A) ? A : o;
					};
				}
				function dc(g, t, o) {
					var A = mp(g);
					function I() {
						for (var P = arguments.length, v = C(P), _ = P, S = np(I); _--;) v[_] = arguments[_];
						var N = P < 3 && v[0] !== S && v[P - 1] !== S ? [] : Sr(v, S);
						return P -= N.length, P < o ? mt(g, t, is, I.placeholder, p, v, N, p, p, o - P) : Qe(this && this !== _e && this instanceof I ? A : g, this, v);
					}
					return I;
				}
				function ht(g) {
					return function(t, o, A) {
						var I = Ae(t);
						if (!He(t)) {
							var P = Y(o, 3);
							t = Te(t), o = function(_) {
								return P(I[_], _, I);
							};
						}
						var v = g(t, o, A);
						return v > -1 ? I[P ? t[v] : v] : p;
					};
				}
				function dt(g) {
					return Dr(function(t) {
						var o = t.length, A = o, I = je.prototype.thru;
						for (g && t.reverse(); A--;) {
							var P = t[A];
							if (typeof P != "function") throw new Ye(F);
							if (I && !v && $s(P) == "wrapper") var v = new je([], !0);
						}
						for (A = v ? A : o; ++A < o;) {
							P = t[A];
							var _ = $s(P), S = _ == "wrapper" ? hi(P) : p;
							S && mi(S[0]) && S[1] == (ue | Z | te | Se) && !S[4].length && S[9] == 1 ? v = v[$s(S[0])].apply(v, S[3]) : v = P.length == 1 && mi(P) ? v[_]() : v.thru(P);
						}
						return function() {
							var N = arguments, R = N[0];
							if (v && N.length == 1 && pe(R)) return v.plant(R).value();
							for (var B = 0, z = o ? t[B].apply(this, N) : R; ++B < o;) z = t[B].call(this, z);
							return z;
						};
					});
				}
				function is(g, t, o, A, I, P, v, _, S, N) {
					var R = t & ue, B = t & M, z = t & W, G = t & (Z | k), J = t & Xe, re = z ? p : mp(g);
					function X() {
						for (var Ee = arguments.length, ae = C(Ee), Ue = Ee; Ue--;) ae[Ue] = arguments[Ue];
						if (G) var fr = np(X), Ur = N$(ae, fr);
						if (A && (ae = Et(ae, A, I, G)), P && (ae = It(ae, P, v, G)), Ee -= Ur, G && Ee < N) {
							var ve = Sr(ae, fr);
							return mt(g, t, is, X.placeholder, o, ae, ve, _, S, N - Ee);
						}
						var ar = B ? o : this, vr = z ? ar[g] : g;
						return Ee = ae.length, _ ? ae = qc(ae, _) : J && Ee > 1 && ae.reverse(), R && S < Ee && (ae.length = S), this && this !== _e && this instanceof X && (vr = re || mp(vr)), vr.apply(ar, ae);
					}
					return X;
				}
				function vt(g, t) {
					return function(o, A) {
						return Za(o, g, t(A), {});
					};
				}
				function gs(g, t) {
					return function(o, A) {
						var I;
						if (o === p && A === p) return t;
						if (o !== p && (I = o), A !== p) {
							if (I === p) return A;
							typeof o == "string" || typeof A == "string" ? (o = Ke(o), A = Ke(A)) : (o = at(o), A = at(A)), I = g(o, A);
						}
						return I;
					};
				}
				function Ii(g) {
					return Dr(function(t) {
						return t = De(t, ke(Y())), ge(function(o) {
							var A = this;
							return g(t, function(I) {
								return Qe(I, A, o);
							});
						});
					});
				}
				function ts(g, t) {
					t = t === p ? " " : Ke(t);
					var o = t.length;
					if (o < 2) return o ? oi(t, g) : t;
					var A = oi(t, Vp(g / ep(t)));
					return jr(t) ? Nr(gr(A), 0, g).join("") : A.slice(0, g);
				}
				function vc(g, t, o, A) {
					var I = t & M, P = mp(g);
					function v() {
						for (var _ = -1, S = arguments.length, N = -1, R = A.length, B = C(R + S), z = this && this !== _e && this instanceof v ? P : g; ++N < R;) B[N] = A[N];
						for (; S--;) B[N++] = arguments[++_];
						return Qe(z, I ? o : this, B);
					}
					return v;
				}
				function yt(g) {
					return function(t, o, A) {
						return A && typeof A != "number" && Me(t, o, A) && (o = A = p), t = dr(t), o === p ? (o = t, t = 0) : o = dr(o), A = A === p ? t < o ? 1 : -1 : dr(A), ac(t, o, A, g);
					};
				}
				function ns(g) {
					return function(t, o) {
						return typeof t == "string" && typeof o == "string" || (t = sr(t), o = sr(o)), g(t, o);
					};
				}
				function mt(g, t, o, A, I, P, v, _, S, N) {
					var R = t & Z, B = R ? v : p, z = R ? p : v, G = R ? P : p, J = R ? p : P;
					t |= R ? te : ie, t &= ~(R ? ie : te), t & Q || (t &= ~(M | W));
					var re = [
						g,
						t,
						I,
						G,
						B,
						J,
						z,
						_,
						S,
						N
					], X = o.apply(p, re);
					return mi(g) && Ut(X, re), X.placeholder = A, Bt(X, g, t);
				}
				function Li(g) {
					var t = ye[g];
					return function(o, A) {
						if (o = sr(o), A = A == null ? 0 : we(se(A), 292), A && Ug(o)) {
							var I = (Fe(o) + "e").split("e");
							return I = (Fe(t(I[0] + "e" + (+I[1] + A))) + "e").split("e"), +(I[0] + "e" + (+I[1] - A));
						}
						return t(o);
					};
				}
				var yc = pp && 1 / Np(new pp([, -0]))[1] == Jr ? function(g) {
					return new pp(g);
				} : zi;
				function _t(g) {
					return function(t) {
						var o = Re(t);
						return o == Ce ? Js(t) : o == ir ? q$(t) : O$(t, g(t));
					};
				}
				function Lr(g, t, o, A, I, P, v, _) {
					var S = t & W;
					if (!S && typeof g != "function") throw new Ye(F);
					var N = A ? A.length : 0;
					if (N || (t &= ~(te | ie), A = I = p), v = v === p ? v : me(se(v), 0), _ = _ === p ? _ : se(_), N -= I ? I.length : 0, t & ie) {
						var R = A, B = I;
						A = I = p;
					}
					var z = S ? p : hi(g), G = [
						g,
						t,
						o,
						A,
						I,
						R,
						B,
						P,
						v,
						_
					];
					if (z && Hc(G, z), g = G[0], t = G[1], o = G[2], A = G[3], I = G[4], _ = G[9] = G[9] === p ? S ? 0 : g.length : me(G[9] - N, 0), !_ && t & (Z | k) && (t &= ~(Z | k)), !t || t == M) var J = hc(g, t, o);
					else t == Z || t == k ? J = dc(g, t, _) : (t == te || t == (M | te)) && !I.length ? J = vc(g, t, o, A) : J = is.apply(p, G);
					return Bt((z ? nt : Ut)(J, G), g, t);
				}
				function Tt(g, t, o, A) {
					return g === p || $r(g, rp[o]) && !fe.call(A, o) ? t : g;
				}
				function xt(g, t, o, A, I, P) {
					return Pe(g) && Pe(t) && (P.set(t, g), es(g, t, p, xt, P), P.delete(t)), g;
				}
				function mc(g) {
					return xp(g) ? p : g;
				}
				function St(g, t, o, A, I, P) {
					var v = o & m, _ = g.length, S = t.length;
					if (_ != S && !(v && S > _)) return !1;
					var N = P.get(g), R = P.get(t);
					if (N && R) return N == t && R == g;
					var B = -1, z = !0, G = o & O ? new qr() : p;
					for (P.set(g, t), P.set(t, g); ++B < _;) {
						var J = g[B], re = t[B];
						if (A) var X = v ? A(re, J, B, t, g, P) : A(J, re, B, g, t, P);
						if (X !== p) {
							if (X) continue;
							z = !1;
							break;
						}
						if (G) {
							if (!qs(t, function(Ee, ae) {
								if (!Fp(G, ae) && (J === Ee || I(J, Ee, o, A, P))) return G.push(ae);
							})) {
								z = !1;
								break;
							}
						} else if (!(J === re || I(J, re, o, A, P))) {
							z = !1;
							break;
						}
					}
					return P.delete(g), P.delete(t), z;
				}
				function _c(g, t, o, A, I, P, v) {
					switch (o) {
						case Xr:
							if (g.byteLength != t.byteLength || g.byteOffset != t.byteOffset) return !1;
							g = g.buffer, t = t.buffer;
						case fp: return !(g.byteLength != t.byteLength || !P(new zp(g), new zp(t)));
						case K:
						case j:
						case cp: return $r(+g, +t);
						case oe: return g.name == t.name && g.message == t.message;
						case op:
						case up: return g == t + "";
						case Ce: var _ = Js;
						case ir:
							var S = A & m;
							if (_ || (_ = Np), g.size != t.size && !S) return !1;
							var N = v.get(g);
							if (N) return N == t;
							A |= O, v.set(g, t);
							var R = St(_(g), _(t), A, I, P, v);
							return v.delete(g), R;
						case Sp: if (Dp) return Dp.call(g) == Dp.call(t);
					}
					return !1;
				}
				function Tc(g, t, o, A, I, P) {
					var v = o & m, _ = Di(g), S = _.length;
					if (S != Di(t).length && !v) return !1;
					for (var N = S; N--;) {
						var R = _[N];
						if (!(v ? R in t : fe.call(t, R))) return !1;
					}
					var B = P.get(g), z = P.get(t);
					if (B && z) return B == t && z == g;
					var G = !0;
					P.set(g, t), P.set(t, g);
					for (var J = v; ++N < S;) {
						R = _[N];
						var re = g[R], X = t[R];
						if (A) var Ee = v ? A(X, re, R, t, g, P) : A(re, X, R, g, t, P);
						if (!(Ee === p ? re === X || I(re, X, o, A, P) : Ee)) {
							G = !1;
							break;
						}
						J || (J = R == "constructor");
					}
					if (G && !J) {
						var ae = g.constructor, Ue = t.constructor;
						ae != Ue && "constructor" in g && "constructor" in t && !(typeof ae == "function" && ae instanceof ae && typeof Ue == "function" && Ue instanceof Ue) && (G = !1);
					}
					return P.delete(g), P.delete(t), G;
				}
				function Dr(g) {
					return Ti(Nt(g, p, Qt), g + "");
				}
				function Di(g) {
					return Jg(g, Te, vi);
				}
				function Pi(g) {
					return Jg(g, We, bt);
				}
				var hi = Kp ? function(g) {
					return Kp.get(g);
				} : zi;
				function $s(g) {
					for (var t = g.name + "", o = sp[t], A = fe.call(sp, t) ? o.length : 0; A--;) {
						var I = o[A], P = I.func;
						if (P == null || P == g) return I.name;
					}
					return t;
				}
				function np(g) {
					return (fe.call(D, "placeholder") ? D : g).placeholder;
				}
				function Y() {
					var g = D.iteratee || Hi;
					return g = g === Hi ? Yg : g, arguments.length ? g(arguments[0], arguments[1]) : g;
				}
				function as(g, t) {
					var o = g.__data__;
					return Nc(t) ? o[typeof t == "string" ? "string" : "hash"] : o.map;
				}
				function di(g) {
					for (var t = Te(g), o = t.length; o--;) {
						var A = t[o], I = g[A];
						t[o] = [
							A,
							I,
							Rt(I)
						];
					}
					return t;
				}
				function Vr(g, t) {
					var o = H$(g, t);
					return Zg(o) ? o : p;
				}
				function xc(g) {
					var t = fe.call(g, Wr), o = g[Wr];
					try {
						g[Wr] = p;
						var A = !0;
					} catch {}
					var I = Hp.call(g);
					return A && (t ? g[Wr] = o : delete g[Wr]), I;
				}
				var vi = Zs ? function(g) {
					return g == null ? [] : (g = Ae(g), Tr(Zs(g), function(t) {
						return Ng.call(g, t);
					}));
				} : qi, bt = Zs ? function(g) {
					for (var t = []; g;) xr(t, vi(g)), g = qp(g);
					return t;
				} : qi, Re = Ne;
				(Ys && Re(new Ys(/* @__PURE__ */ new ArrayBuffer(1))) != Xr || Ep && Re(new Ep()) != Ce || js && Re(js.resolve()) != Qi || pp && Re(new pp()) != ir || Ip && Re(new Ip()) != lp) && (Re = function(g) {
					var t = Ne(g), o = t == Ar ? g.constructor : p, A = o ? kr(o) : "";
					if (A) switch (A) {
						case oa: return Xr;
						case ua: return Ce;
						case la: return Qi;
						case fa: return ir;
						case Fa: return lp;
					}
					return t;
				});
				function Sc(g, t, o) {
					for (var A = -1, I = o.length; ++A < I;) {
						var P = o[A], v = P.size;
						switch (P.type) {
							case "drop":
								g += v;
								break;
							case "dropRight":
								t -= v;
								break;
							case "take":
								t = we(t, g + v);
								break;
							case "takeRight":
								g = me(g, t - v);
								break;
						}
					}
					return {
						start: g,
						end: t
					};
				}
				function bc(g) {
					var t = g.match(zn);
					return t ? t[1].split(qn) : [];
				}
				function Ct(g, t, o) {
					t = Or(t, g);
					for (var A = -1, I = t.length, P = !1; ++A < I;) {
						var v = nr(t[A]);
						if (!(P = g != null && o(g, v))) break;
						g = g[v];
					}
					return P || ++A != I ? P : (I = g == null ? 0 : g.length, !!I && As(I) && Pr(v, I) && (pe(g) || Kr(g)));
				}
				function Cc(g) {
					var t = g.length, o = new g.constructor(t);
					return t && typeof g[0] == "string" && fe.call(g, "index") && (o.index = g.index, o.input = g.input), o;
				}
				function wt(g) {
					return typeof g.constructor == "function" && !_p(g) ? ip(qp(g)) : {};
				}
				function wc(g, t, o) {
					var A = g.constructor;
					switch (t) {
						case fp: return Ei(g);
						case K:
						case j: return new A(+g);
						case Xr: return Ac(g, o);
						case ds:
						case vs:
						case ys:
						case ms:
						case _s:
						case Ts:
						case xs:
						case Ss:
						case bs: return Ft(g, o);
						case Ce: return new A();
						case cp:
						case up: return new A(g);
						case op: return Ec(g);
						case ir: return new A();
						case Sp: return Ic(g);
					}
				}
				function Rc(g, t) {
					var o = t.length;
					if (!o) return g;
					var A = o - 1;
					return t[A] = (o > 1 ? "& " : "") + t[A], t = t.join(o > 2 ? ", " : " "), g.replace(Wn, `{
/* [wrapped with ` + t + `] */
`);
				}
				function Oc(g) {
					return pe(g) || Kr(g) || !!(Mg && g && g[Mg]);
				}
				function Pr(g, t) {
					var o = typeof g;
					return t = t ?? mr, !!t && (o == "number" || o != "symbol" && Zn.test(g)) && g > -1 && g % 1 == 0 && g < t;
				}
				function Me(g, t, o) {
					if (!Pe(o)) return !1;
					var A = typeof t;
					return (A == "number" ? He(o) && Pr(t, o.length) : A == "string" && t in o) ? $r(o[t], g) : !1;
				}
				function yi(g, t) {
					if (pe(g)) return !1;
					var o = typeof g;
					return o == "number" || o == "symbol" || o == "boolean" || g == null || Je(g) ? !0 : Mn.test(g) || !Nn.test(g) || t != null && g in Ae(t);
				}
				function Nc(g) {
					var t = typeof g;
					return t == "string" || t == "number" || t == "symbol" || t == "boolean" ? g !== "__proto__" : g === null;
				}
				function mi(g) {
					var t = $s(g), o = D[t];
					if (typeof o != "function" || !(t in $e.prototype)) return !1;
					if (g === o) return !0;
					var A = hi(o);
					return !!A && g === A[0];
				}
				function Mc(g) {
					return !!wg && wg in g;
				}
				var Uc = Up ? hr : Gi;
				function _p(g) {
					var t = g && g.constructor;
					return g === (typeof t == "function" && t.prototype || rp);
				}
				function Rt(g) {
					return g === g && !Pe(g);
				}
				function Ot(g, t) {
					return function(o) {
						return o == null ? !1 : o[g] === t && (t !== p || g in Ae(o));
					};
				}
				function Bc(g) {
					var t = fs(g, function(A) {
						return o.size === E && o.clear(), A;
					}), o = t.cache;
					return t;
				}
				function Hc(g, t) {
					var o = g[1], A = t[1], I = o | A, P = I < (M | W | ue), v = A == ue && o == Z || A == ue && o == Se && g[7].length <= t[8] || A == (ue | Se) && t[7].length <= t[8] && o == Z;
					if (!(P || v)) return g;
					A & M && (g[2] = t[2], I |= o & M ? 0 : Q);
					var _ = t[3];
					if (_) {
						var S = g[3];
						g[3] = S ? Et(S, _, t[4]) : _, g[4] = S ? Sr(g[3], L) : t[4];
					}
					return _ = t[5], _ && (S = g[5], g[5] = S ? It(S, _, t[6]) : _, g[6] = S ? Sr(g[5], L) : t[6]), _ = t[7], _ && (g[7] = _), A & ue && (g[8] = g[8] == null ? t[8] : we(g[8], t[8])), g[9] == null && (g[9] = t[9]), g[0] = t[0], g[1] = I, g;
				}
				function Wc(g) {
					var t = [];
					if (g != null) for (var o in Ae(g)) t.push(o);
					return t;
				}
				function zc(g) {
					return Hp.call(g);
				}
				function Nt(g, t, o) {
					return t = me(t === p ? g.length - 1 : t, 0), function() {
						for (var A = arguments, I = -1, P = me(A.length - t, 0), v = C(P); ++I < P;) v[I] = A[t + I];
						I = -1;
						for (var _ = C(t + 1); ++I < t;) _[I] = A[I];
						return _[t] = o(v), Qe(g, this, _);
					};
				}
				function Mt(g, t) {
					return t.length < 2 ? g : Qr(g, rr(t, 0, -1));
				}
				function qc(g, t) {
					for (var o = g.length, A = we(t.length, o), I = Be(g); A--;) {
						var P = t[A];
						g[A] = Pr(P, o) ? I[P] : p;
					}
					return g;
				}
				function _i(g, t) {
					if (!(t === "constructor" && typeof g[t] == "function") && t != "__proto__") return g[t];
				}
				var Ut = Ht(nt), Tp = ia || function(g, t) {
					return _e.setTimeout(g, t);
				}, Ti = Ht(uc);
				function Bt(g, t, o) {
					var A = t + "";
					return Ti(g, Rc(A, Gc(bc(A), o)));
				}
				function Ht(g) {
					var t = 0, o = 0;
					return function() {
						var A = $a(), I = yr - (A - o);
						if (o = A, I > 0) {
							if (++t >= Fr) return arguments[0];
						} else t = 0;
						return g.apply(p, arguments);
					};
				}
				function cs(g, t) {
					var o = -1, A = g.length, I = A - 1;
					for (t = t === p ? A : t; ++o < t;) {
						var P = ci(o, I), v = g[P];
						g[P] = g[o], g[o] = v;
					}
					return g.length = t, g;
				}
				var Wt = Bc(function(g) {
					var t = [];
					return g.charCodeAt(0) === 46 && t.push(""), g.replace(Un, function(o, A, I, P) {
						t.push(I ? P.replace(Qn, "$1") : A || o);
					}), t;
				});
				function nr(g) {
					if (typeof g == "string" || Je(g)) return g;
					var t = g + "";
					return t == "0" && 1 / g == -Infinity ? "-0" : t;
				}
				function kr(g) {
					if (g != null) {
						try {
							return Bp.call(g);
						} catch {}
						try {
							return g + "";
						} catch {}
					}
					return "";
				}
				function Gc(g, t) {
					return Ve(U, function(o) {
						var A = "_." + o[0];
						t & o[1] && !Rp(g, A) && g.push(A);
					}), g.sort();
				}
				function zt(g) {
					if (g instanceof $e) return g.clone();
					var t = new je(g.__wrapped__, g.__chain__);
					return t.__actions__ = Be(g.__actions__), t.__index__ = g.__index__, t.__values__ = g.__values__, t;
				}
				function Qc(g, t, o) {
					(o ? Me(g, t, o) : t === p) ? t = 1 : t = me(se(t), 0);
					var A = g == null ? 0 : g.length;
					if (!A || t < 1) return [];
					for (var I = 0, P = 0, v = C(Vp(A / t)); I < A;) v[P++] = rr(g, I, I += t);
					return v;
				}
				function Vc(g) {
					for (var t = -1, o = g == null ? 0 : g.length, A = 0, I = []; ++t < o;) {
						var P = g[t];
						P && (I[A++] = P);
					}
					return I;
				}
				function kc() {
					var g = arguments.length;
					if (!g) return [];
					for (var t = C(g - 1), o = arguments[0], A = g; A--;) t[A - 1] = arguments[A];
					return xr(pe(o) ? Be(o) : [o], xe(t, 1));
				}
				var Kc = ge(function(g, t) {
					return de(g) ? hp(g, xe(t, 1, de, !0)) : [];
				}), Jc = ge(function(g, t) {
					var o = pr(t);
					return de(o) && (o = p), de(g) ? hp(g, xe(t, 1, de, !0), Y(o, 2)) : [];
				}), Xc = ge(function(g, t) {
					var o = pr(t);
					return de(o) && (o = p), de(g) ? hp(g, xe(t, 1, de, !0), p, o) : [];
				});
				function Zc(g, t, o) {
					var A = g == null ? 0 : g.length;
					return A ? (t = o || t === p ? 1 : se(t), rr(g, t < 0 ? 0 : t, A)) : [];
				}
				function Yc(g, t, o) {
					var A = g == null ? 0 : g.length;
					return A ? (t = o || t === p ? 1 : se(t), t = A - t, rr(g, 0, t < 0 ? 0 : t)) : [];
				}
				function jc(g, t) {
					return g && g.length ? ps(g, Y(t, 3), !0, !0) : [];
				}
				function eo(g, t) {
					return g && g.length ? ps(g, Y(t, 3), !0) : [];
				}
				function ro(g, t, o, A) {
					var I = g == null ? 0 : g.length;
					return I ? (o && typeof o != "number" && Me(g, t, o) && (o = 0, A = I), ka(g, t, o, A)) : [];
				}
				function qt(g, t, o) {
					var A = g == null ? 0 : g.length;
					if (!A) return -1;
					var I = o == null ? 0 : se(o);
					return I < 0 && (I = me(A + I, 0)), Op(g, Y(t, 3), I);
				}
				function Gt(g, t, o) {
					var A = g == null ? 0 : g.length;
					if (!A) return -1;
					var I = A - 1;
					return o !== p && (I = se(o), I = o < 0 ? me(A + I, 0) : we(I, A - 1)), Op(g, Y(t, 3), I, !0);
				}
				function Qt(g) {
					return g != null && g.length ? xe(g, 1) : [];
				}
				function po(g) {
					return g != null && g.length ? xe(g, Jr) : [];
				}
				function so(g, t) {
					return g != null && g.length ? (t = t === p ? 1 : se(t), xe(g, t)) : [];
				}
				function io(g) {
					for (var t = -1, o = g == null ? 0 : g.length, A = {}; ++t < o;) {
						var I = g[t];
						or(A, I[0], I[1]);
					}
					return A;
				}
				function Vt(g) {
					return g && g.length ? g[0] : p;
				}
				function go(g, t, o) {
					var A = g == null ? 0 : g.length;
					if (!A) return -1;
					var I = o == null ? 0 : se(o);
					return I < 0 && (I = me(A + I, 0)), Yr(g, t, I);
				}
				function to(g) {
					return g != null && g.length ? rr(g, 0, -1) : [];
				}
				var no = ge(function(g) {
					var t = De(g, Fi);
					return t.length && t[0] === g[0] ? gi(t) : [];
				}), $o = ge(function(g) {
					var t = pr(g), o = De(g, Fi);
					return t === pr(o) ? t = p : o.pop(), o.length && o[0] === g[0] ? gi(o, Y(t, 2)) : [];
				}), ao = ge(function(g) {
					var t = pr(g), o = De(g, Fi);
					return t = typeof t == "function" ? t : p, t && o.pop(), o.length && o[0] === g[0] ? gi(o, p, t) : [];
				});
				function co(g, t) {
					return g == null ? "" : ta.call(g, t);
				}
				function pr(g) {
					var t = g == null ? 0 : g.length;
					return t ? g[t - 1] : p;
				}
				function oo(g, t, o) {
					var A = g == null ? 0 : g.length;
					if (!A) return -1;
					var I = A;
					return o !== p && (I = se(o), I = I < 0 ? me(A + I, 0) : we(I, A - 1)), t === t ? Q$(g, t, I) : Op(g, yg, I, !0);
				}
				function uo(g, t) {
					return g && g.length ? st(g, se(t)) : p;
				}
				var lo = ge(kt);
				function kt(g, t) {
					return g && g.length && t && t.length ? ai(g, t) : g;
				}
				function fo(g, t, o) {
					return g && g.length && t && t.length ? ai(g, t, Y(o, 2)) : g;
				}
				function Fo(g, t, o) {
					return g && g.length && t && t.length ? ai(g, t, p, o) : g;
				}
				var Ao = Dr(function(g, t) {
					var o = g == null ? 0 : g.length, A = ri(g, t);
					return tt(g, De(t, function(I) {
						return Pr(I, o) ? +I : I;
					}).sort(At)), A;
				});
				function Eo(g, t) {
					var o = [];
					if (!(g && g.length)) return o;
					var A = -1, I = [], P = g.length;
					for (t = Y(t, 3); ++A < P;) {
						var v = g[A];
						t(v, A, g) && (o.push(v), I.push(A));
					}
					return tt(g, I), o;
				}
				function xi(g) {
					return g == null ? g : ca.call(g);
				}
				function Io(g, t, o) {
					var A = g == null ? 0 : g.length;
					return A ? (o && typeof o != "number" && Me(g, t, o) ? (t = 0, o = A) : (t = t == null ? 0 : se(t), o = o === p ? A : se(o)), rr(g, t, o)) : [];
				}
				function Lo(g, t) {
					return rs(g, t);
				}
				function Do(g, t, o) {
					return ui(g, t, Y(o, 2));
				}
				function Po(g, t) {
					var o = g == null ? 0 : g.length;
					if (o) {
						var A = rs(g, t);
						if (A < o && $r(g[A], t)) return A;
					}
					return -1;
				}
				function ho(g, t) {
					return rs(g, t, !0);
				}
				function vo(g, t, o) {
					return ui(g, t, Y(o, 2), !0);
				}
				function yo(g, t) {
					if (g != null && g.length) {
						var o = rs(g, t, !0) - 1;
						if ($r(g[o], t)) return o;
					}
					return -1;
				}
				function mo(g) {
					return g && g.length ? $t(g) : [];
				}
				function _o(g, t) {
					return g && g.length ? $t(g, Y(t, 2)) : [];
				}
				function To(g) {
					var t = g == null ? 0 : g.length;
					return t ? rr(g, 1, t) : [];
				}
				function xo(g, t, o) {
					return g && g.length ? (t = o || t === p ? 1 : se(t), rr(g, 0, t < 0 ? 0 : t)) : [];
				}
				function So(g, t, o) {
					var A = g == null ? 0 : g.length;
					return A ? (t = o || t === p ? 1 : se(t), t = A - t, rr(g, t < 0 ? 0 : t, A)) : [];
				}
				function bo(g, t) {
					return g && g.length ? ps(g, Y(t, 3), !1, !0) : [];
				}
				function Co(g, t) {
					return g && g.length ? ps(g, Y(t, 3)) : [];
				}
				var wo = ge(function(g) {
					return Rr(xe(g, 1, de, !0));
				}), Ro = ge(function(g) {
					var t = pr(g);
					return de(t) && (t = p), Rr(xe(g, 1, de, !0), Y(t, 2));
				}), Oo = ge(function(g) {
					var t = pr(g);
					return t = typeof t == "function" ? t : p, Rr(xe(g, 1, de, !0), p, t);
				});
				function No(g) {
					return g && g.length ? Rr(g) : [];
				}
				function Mo(g, t) {
					return g && g.length ? Rr(g, Y(t, 2)) : [];
				}
				function Uo(g, t) {
					return t = typeof t == "function" ? t : p, g && g.length ? Rr(g, p, t) : [];
				}
				function Si(g) {
					if (!(g && g.length)) return [];
					var t = 0;
					return g = Tr(g, function(o) {
						if (de(o)) return t = me(o.length, t), !0;
					}), ks(t, function(o) {
						return De(g, Gs(o));
					});
				}
				function Kt(g, t) {
					if (!(g && g.length)) return [];
					var o = Si(g);
					return t == null ? o : De(o, function(A) {
						return Qe(t, p, A);
					});
				}
				var Bo = ge(function(g, t) {
					return de(g) ? hp(g, t) : [];
				}), Ho = ge(function(g) {
					return fi(Tr(g, de));
				}), Wo = ge(function(g) {
					var t = pr(g);
					return de(t) && (t = p), fi(Tr(g, de), Y(t, 2));
				}), zo = ge(function(g) {
					var t = pr(g);
					return t = typeof t == "function" ? t : p, fi(Tr(g, de), p, t);
				}), qo = ge(Si);
				function Go(g, t) {
					return ut(g || [], t || [], Pp);
				}
				function Qo(g, t) {
					return ut(g || [], t || [], yp);
				}
				var Vo = ge(function(g) {
					var t = g.length, o = t > 1 ? g[t - 1] : p;
					return o = typeof o == "function" ? (g.pop(), o) : p, Kt(g, o);
				});
				function Jt(g) {
					var t = D(g);
					return t.__chain__ = !0, t;
				}
				function ko(g, t) {
					return t(g), g;
				}
				function os(g, t) {
					return t(g);
				}
				var Ko = Dr(function(g) {
					var t = g.length, o = t ? g[0] : 0, A = this.__wrapped__, I = function(P) {
						return ri(P, g);
					};
					return t > 1 || this.__actions__.length || !(A instanceof $e) || !Pr(o) ? this.thru(I) : (A = A.slice(o, +o + (t ? 1 : 0)), A.__actions__.push({
						func: os,
						args: [I],
						thisArg: p
					}), new je(A, this.__chain__).thru(function(P) {
						return t && !P.length && P.push(p), P;
					}));
				});
				function Jo() {
					return Jt(this);
				}
				function Xo() {
					return new je(this.value(), this.__chain__);
				}
				function Zo() {
					this.__values__ === p && (this.__values__ = cn(this.value()));
					var g = this.__index__ >= this.__values__.length;
					return {
						done: g,
						value: g ? p : this.__values__[this.__index__++]
					};
				}
				function Yo() {
					return this;
				}
				function jo(g) {
					for (var t, o = this; o instanceof Xp;) {
						var A = zt(o);
						A.__index__ = 0, A.__values__ = p, t ? I.__wrapped__ = A : t = A;
						var I = A;
						o = o.__wrapped__;
					}
					return I.__wrapped__ = g, t;
				}
				function eu() {
					var g = this.__wrapped__;
					if (g instanceof $e) {
						var t = g;
						return this.__actions__.length && (t = new $e(this)), t = t.reverse(), t.__actions__.push({
							func: os,
							args: [xi],
							thisArg: p
						}), new je(t, this.__chain__);
					}
					return this.thru(xi);
				}
				function ru() {
					return ot(this.__wrapped__, this.__actions__);
				}
				var pu = ss(function(g, t, o) {
					fe.call(g, o) ? ++g[o] : or(g, o, 1);
				});
				function su(g, t, o) {
					var A = pe(g) ? dg : Va;
					return o && Me(g, t, o) && (t = p), A(g, Y(t, 3));
				}
				function iu(g, t) {
					return (pe(g) ? Tr : kg)(g, Y(t, 3));
				}
				var gu = ht(qt), tu = ht(Gt);
				function nu(g, t) {
					return xe(us(g, t), 1);
				}
				function $u(g, t) {
					return xe(us(g, t), Jr);
				}
				function au(g, t, o) {
					return o = o === p ? 1 : se(o), xe(us(g, t), o);
				}
				function Xt(g, t) {
					return (pe(g) ? Ve : wr)(g, Y(t, 3));
				}
				function Zt(g, t) {
					return (pe(g) ? T$ : Vg)(g, Y(t, 3));
				}
				var cu = ss(function(g, t, o) {
					fe.call(g, o) ? g[o].push(t) : or(g, o, [t]);
				});
				function ou(g, t, o, A) {
					g = He(g) ? g : ap(g), o = o && !A ? se(o) : 0;
					var I = g.length;
					return o < 0 && (o = me(I + o, 0)), Es(g) ? o <= I && g.indexOf(t, o) > -1 : !!I && Yr(g, t, o) > -1;
				}
				var uu = ge(function(g, t, o) {
					var A = -1, I = typeof t == "function", P = He(g) ? C(g.length) : [];
					return wr(g, function(v) {
						P[++A] = I ? Qe(t, v, o) : dp(v, t, o);
					}), P;
				}), lu = ss(function(g, t, o) {
					or(g, o, t);
				});
				function us(g, t) {
					return (pe(g) ? De : jg)(g, Y(t, 3));
				}
				function fu(g, t, o, A) {
					return g == null ? [] : (pe(t) || (t = t == null ? [] : [t]), o = A ? p : o, pe(o) || (o = o == null ? [] : [o]), it(g, t, o));
				}
				var Fu = ss(function(g, t, o) {
					g[o ? 0 : 1].push(t);
				}, function() {
					return [[], []];
				});
				function Au(g, t, o) {
					var A = pe(g) ? zs : _g, I = arguments.length < 3;
					return A(g, Y(t, 4), o, I, wr);
				}
				function Eu(g, t, o) {
					var A = pe(g) ? x$ : _g, I = arguments.length < 3;
					return A(g, Y(t, 4), o, I, Vg);
				}
				function Iu(g, t) {
					return (pe(g) ? Tr : kg)(g, Fs(Y(t, 3)));
				}
				function Lu(g) {
					return (pe(g) ? zg : cc)(g);
				}
				function Du(g, t, o) {
					return (o ? Me(g, t, o) : t === p) ? t = 1 : t = se(t), (pe(g) ? Wa : oc)(g, t);
				}
				function Pu(g) {
					return (pe(g) ? za : lc)(g);
				}
				function hu(g) {
					if (g == null) return 0;
					if (He(g)) return Es(g) ? ep(g) : g.length;
					var t = Re(g);
					return t == Ce || t == ir ? g.size : ni(g).length;
				}
				function du(g, t, o) {
					var A = pe(g) ? qs : fc;
					return o && Me(g, t, o) && (t = p), A(g, Y(t, 3));
				}
				var vu = ge(function(g, t) {
					if (g == null) return [];
					var o = t.length;
					return o > 1 && Me(g, t[0], t[1]) ? t = [] : o > 2 && Me(t[0], t[1], t[2]) && (t = [t[0]]), it(g, xe(t, 1), []);
				}), ls = sa || function() {
					return _e.Date.now();
				};
				function yu(g, t) {
					if (typeof t != "function") throw new Ye(F);
					return g = se(g), function() {
						if (--g < 1) return t.apply(this, arguments);
					};
				}
				function Yt(g, t, o) {
					return t = o ? p : t, t = g && t == null ? g.length : t, Lr(g, ue, p, p, p, p, t);
				}
				function jt(g, t) {
					var o;
					if (typeof t != "function") throw new Ye(F);
					return g = se(g), function() {
						return --g > 0 && (o = t.apply(this, arguments)), g <= 1 && (t = p), o;
					};
				}
				var bi = ge(function(g, t, o) {
					var A = M;
					if (o.length) {
						var I = Sr(o, np(bi));
						A |= te;
					}
					return Lr(g, A, t, o, I);
				}), en = ge(function(g, t, o) {
					var A = M | W;
					if (o.length) {
						var I = Sr(o, np(en));
						A |= te;
					}
					return Lr(t, A, g, o, I);
				});
				function rn(g, t, o) {
					t = o ? p : t;
					var A = Lr(g, Z, p, p, p, p, p, t);
					return A.placeholder = rn.placeholder, A;
				}
				function pn(g, t, o) {
					t = o ? p : t;
					var A = Lr(g, k, p, p, p, p, p, t);
					return A.placeholder = pn.placeholder, A;
				}
				function sn(g, t, o) {
					var A, I, P, v, _, S, N = 0, R = !1, B = !1, z = !0;
					if (typeof g != "function") throw new Ye(F);
					t = sr(t) || 0, Pe(o) && (R = !!o.leading, B = "maxWait" in o, P = B ? me(sr(o.maxWait) || 0, t) : P, z = "trailing" in o ? !!o.trailing : z);
					function G(ve) {
						var ar = A, vr = I;
						return A = I = p, N = ve, v = g.apply(vr, ar), v;
					}
					function J(ve) {
						return N = ve, _ = Tp(Ee, t), R ? G(ve) : v;
					}
					function re(ve) {
						var ar = ve - S, vr = ve - N, vn = t - ar;
						return B ? we(vn, P - vr) : vn;
					}
					function X(ve) {
						var ar = ve - S, vr = ve - N;
						return S === p || ar >= t || ar < 0 || B && vr >= P;
					}
					function Ee() {
						var ve = ls();
						if (X(ve)) return ae(ve);
						_ = Tp(Ee, re(ve));
					}
					function ae(ve) {
						return _ = p, z && A ? G(ve) : (A = I = p, v);
					}
					function Ue() {
						_ !== p && lt(_), N = 0, A = S = I = _ = p;
					}
					function fr() {
						return _ === p ? v : ae(ls());
					}
					function Ur() {
						var ve = ls(), ar = X(ve);
						if (A = arguments, I = this, S = ve, ar) {
							if (_ === p) return J(S);
							if (B) return lt(_), _ = Tp(Ee, t), G(S);
						}
						return _ === p && (_ = Tp(Ee, t)), v;
					}
					return Ur.cancel = Ue, Ur.flush = fr, Ur;
				}
				var mu = ge(function(g, t) {
					return Qg(g, 1, t);
				}), _u = ge(function(g, t, o) {
					return Qg(g, sr(t) || 0, o);
				});
				function Tu(g) {
					return Lr(g, Xe);
				}
				function fs(g, t) {
					if (typeof g != "function" || t != null && typeof t != "function") throw new Ye(F);
					var o = function() {
						var A = arguments, I = t ? t.apply(this, A) : A[0], P = o.cache;
						if (P.has(I)) return P.get(I);
						var v = g.apply(this, A);
						return o.cache = P.set(I, v) || P, v;
					};
					return o.cache = new (fs.Cache || Ir)(), o;
				}
				fs.Cache = Ir;
				function Fs(g) {
					if (typeof g != "function") throw new Ye(F);
					return function() {
						var t = arguments;
						switch (t.length) {
							case 0: return !g.call(this);
							case 1: return !g.call(this, t[0]);
							case 2: return !g.call(this, t[0], t[1]);
							case 3: return !g.call(this, t[0], t[1], t[2]);
						}
						return !g.apply(this, t);
					};
				}
				function xu(g) {
					return jt(2, g);
				}
				var Su = Fc(function(g, t) {
					t = t.length == 1 && pe(t[0]) ? De(t[0], ke(Y())) : De(xe(t, 1), ke(Y()));
					var o = t.length;
					return ge(function(A) {
						for (var I = -1, P = we(A.length, o); ++I < P;) A[I] = t[I].call(this, A[I]);
						return Qe(g, this, A);
					});
				}), Ci = ge(function(g, t) {
					return Lr(g, te, p, t, Sr(t, np(Ci)));
				}), gn = ge(function(g, t) {
					return Lr(g, ie, p, t, Sr(t, np(gn)));
				}), bu = Dr(function(g, t) {
					return Lr(g, Se, p, p, p, t);
				});
				function Cu(g, t) {
					if (typeof g != "function") throw new Ye(F);
					return t = t === p ? t : se(t), ge(g, t);
				}
				function wu(g, t) {
					if (typeof g != "function") throw new Ye(F);
					return t = t == null ? 0 : me(se(t), 0), ge(function(o) {
						var A = o[t], I = Nr(o, 0, t);
						return A && xr(I, A), Qe(g, this, I);
					});
				}
				function Ru(g, t, o) {
					var A = !0, I = !0;
					if (typeof g != "function") throw new Ye(F);
					return Pe(o) && (A = "leading" in o ? !!o.leading : A, I = "trailing" in o ? !!o.trailing : I), sn(g, t, {
						leading: A,
						maxWait: t,
						trailing: I
					});
				}
				function Ou(g) {
					return Yt(g, 1);
				}
				function Nu(g, t) {
					return Ci(Ai(t), g);
				}
				function Mu() {
					if (!arguments.length) return [];
					var g = arguments[0];
					return pe(g) ? g : [g];
				}
				function Uu(g) {
					return er(g, T);
				}
				function Bu(g, t) {
					return t = typeof t == "function" ? t : p, er(g, T, t);
				}
				function Hu(g) {
					return er(g, 5);
				}
				function Wu(g, t) {
					return t = typeof t == "function" ? t : p, er(g, 5, t);
				}
				function zu(g, t) {
					return t == null || Gg(g, t, Te(t));
				}
				function $r(g, t) {
					return g === t || g !== g && t !== t;
				}
				var qu = ns(ii), Gu = ns(function(g, t) {
					return g >= t;
				}), Kr = Xg((function() {
					return arguments;
				})()) ? Xg : function(g) {
					return he(g) && fe.call(g, "callee") && !Ng.call(g, "callee");
				}, pe = C.isArray, Qu = Eg ? ke(Eg) : Ya;
				function He(g) {
					return g != null && As(g.length) && !hr(g);
				}
				function de(g) {
					return he(g) && He(g);
				}
				function Vu(g) {
					return g === !0 || g === !1 || he(g) && Ne(g) == K;
				}
				var Mr = ga || Gi, ku = Ig ? ke(Ig) : ja;
				function Ku(g) {
					return he(g) && g.nodeType === 1 && !xp(g);
				}
				function Ju(g) {
					if (g == null) return !0;
					if (He(g) && (pe(g) || typeof g == "string" || typeof g.splice == "function" || Mr(g) || $p(g) || Kr(g))) return !g.length;
					var t = Re(g);
					if (t == Ce || t == ir) return !g.size;
					if (_p(g)) return !ni(g).length;
					for (var o in g) if (fe.call(g, o)) return !1;
					return !0;
				}
				function Xu(g, t) {
					return vp(g, t);
				}
				function Zu(g, t, o) {
					o = typeof o == "function" ? o : p;
					var A = o ? o(g, t) : p;
					return A === p ? vp(g, t, p, o) : !!A;
				}
				function wi(g) {
					if (!he(g)) return !1;
					var t = Ne(g);
					return t == oe || t == ce || typeof g.message == "string" && typeof g.name == "string" && !xp(g);
				}
				function Yu(g) {
					return typeof g == "number" && Ug(g);
				}
				function hr(g) {
					if (!Pe(g)) return !1;
					var t = Ne(g);
					return t == cr || t == _r || t == ne || t == mn;
				}
				function tn(g) {
					return typeof g == "number" && g == se(g);
				}
				function As(g) {
					return typeof g == "number" && g > -1 && g % 1 == 0 && g <= mr;
				}
				function Pe(g) {
					var t = typeof g;
					return g != null && (t == "object" || t == "function");
				}
				function he(g) {
					return g != null && typeof g == "object";
				}
				var nn = Lg ? ke(Lg) : rc;
				function ju(g, t) {
					return g === t || ti(g, t, di(t));
				}
				function el(g, t, o) {
					return o = typeof o == "function" ? o : p, ti(g, t, di(t), o);
				}
				function rl(g) {
					return $n(g) && g != +g;
				}
				function pl(g) {
					if (Uc(g)) throw new ee($);
					return Zg(g);
				}
				function sl(g) {
					return g === null;
				}
				function il(g) {
					return g == null;
				}
				function $n(g) {
					return typeof g == "number" || he(g) && Ne(g) == cp;
				}
				function xp(g) {
					if (!he(g) || Ne(g) != Ar) return !1;
					var t = qp(g);
					if (t === null) return !0;
					var o = fe.call(t, "constructor") && t.constructor;
					return typeof o == "function" && o instanceof o && Bp.call(o) == j$;
				}
				var Ri = Dg ? ke(Dg) : pc;
				function gl(g) {
					return tn(g) && g >= -9007199254740991 && g <= mr;
				}
				var an = Pg ? ke(Pg) : sc;
				function Es(g) {
					return typeof g == "string" || !pe(g) && he(g) && Ne(g) == up;
				}
				function Je(g) {
					return typeof g == "symbol" || he(g) && Ne(g) == Sp;
				}
				var $p = hg ? ke(hg) : ic;
				function tl(g) {
					return g === p;
				}
				function nl(g) {
					return he(g) && Re(g) == lp;
				}
				function $l(g) {
					return he(g) && Ne(g) == Tn;
				}
				var al = ns($i), cl = ns(function(g, t) {
					return g <= t;
				});
				function cn(g) {
					if (!g) return [];
					if (He(g)) return Es(g) ? gr(g) : Be(g);
					if (Ap && g[Ap]) return z$(g[Ap]());
					var t = Re(g);
					return (t == Ce ? Js : t == ir ? Np : ap)(g);
				}
				function dr(g) {
					return g ? (g = sr(g), g === Jr || g === -Infinity ? (g < 0 ? -1 : 1) * Ds : g === g ? g : 0) : g === 0 ? g : 0;
				}
				function se(g) {
					var t = dr(g), o = t % 1;
					return t === t ? o ? t - o : t : 0;
				}
				function on(g) {
					return g ? Gr(se(g), 0, Ge) : 0;
				}
				function sr(g) {
					if (typeof g == "number") return g;
					if (Je(g)) return Br;
					if (Pe(g)) {
						var t = typeof g.valueOf == "function" ? g.valueOf() : g;
						g = Pe(t) ? t + "" : t;
					}
					if (typeof g != "string") return g === 0 ? g : +g;
					g = Tg(g);
					var o = Kn.test(g);
					return o || Xn.test(g) ? y$(g.slice(2), o ? 2 : 8) : kn.test(g) ? Br : +g;
				}
				function un(g) {
					return lr(g, We(g));
				}
				function ol(g) {
					return g ? Gr(se(g), -9007199254740991, mr) : g === 0 ? g : 0;
				}
				function Fe(g) {
					return g == null ? "" : Ke(g);
				}
				var ul = gp(function(g, t) {
					if (_p(t) || He(t)) {
						lr(t, Te(t), g);
						return;
					}
					for (var o in t) fe.call(t, o) && Pp(g, o, t[o]);
				}), ln = gp(function(g, t) {
					lr(t, We(t), g);
				}), fn = gp(function(g, t, o, A) {
					lr(t, We(t), g, A);
				}), Oi = gp(function(g, t, o, A) {
					lr(t, Te(t), g, A);
				}), ll = Dr(ri);
				function fl(g, t) {
					var o = ip(g);
					return t == null ? o : qg(o, t);
				}
				var Fl = ge(function(g, t) {
					g = Ae(g);
					var o = -1, A = t.length, I = A > 2 ? t[2] : p;
					for (I && Me(t[0], t[1], I) && (A = 1); ++o < A;) for (var P = t[o], v = We(P), _ = -1, S = v.length; ++_ < S;) {
						var N = v[_], R = g[N];
						(R === p || $r(R, rp[N]) && !fe.call(g, N)) && (g[N] = P[N]);
					}
					return g;
				}), Al = ge(function(g) {
					return g.push(p, xt), Qe(Fn, p, g);
				});
				function El(g, t) {
					return vg(g, Y(t, 3), ur);
				}
				function Il(g, t) {
					return vg(g, Y(t, 3), si);
				}
				function Ll(g, t) {
					return g == null ? g : pi(g, Y(t, 3), We);
				}
				function Dl(g, t) {
					return g == null ? g : Kg(g, Y(t, 3), We);
				}
				function Pl(g, t) {
					return g && ur(g, Y(t, 3));
				}
				function hl(g, t) {
					return g && si(g, Y(t, 3));
				}
				function dl(g) {
					return g == null ? [] : jp(g, Te(g));
				}
				function vl(g) {
					return g == null ? [] : jp(g, We(g));
				}
				function Ni(g, t, o) {
					var A = g == null ? p : Qr(g, t);
					return A === p ? o : A;
				}
				function yl(g, t) {
					return g != null && Ct(g, t, Ka);
				}
				function Mi(g, t) {
					return g != null && Ct(g, t, Ja);
				}
				var ml = vt(function(g, t, o) {
					t != null && typeof t.toString != "function" && (t = Hp.call(t)), g[t] = o;
				}, Bi(ze)), _l = vt(function(g, t, o) {
					t != null && typeof t.toString != "function" && (t = Hp.call(t)), fe.call(g, t) ? g[t].push(o) : g[t] = [o];
				}, Y), Tl = ge(dp);
				function Te(g) {
					return He(g) ? Wg(g) : ni(g);
				}
				function We(g) {
					return He(g) ? Wg(g, !0) : gc(g);
				}
				function xl(g, t) {
					var o = {};
					return t = Y(t, 3), ur(g, function(A, I, P) {
						or(o, t(A, I, P), A);
					}), o;
				}
				function Sl(g, t) {
					var o = {};
					return t = Y(t, 3), ur(g, function(A, I, P) {
						or(o, I, t(A, I, P));
					}), o;
				}
				var bl = gp(function(g, t, o) {
					es(g, t, o);
				}), Fn = gp(function(g, t, o, A) {
					es(g, t, o, A);
				}), Cl = Dr(function(g, t) {
					var o = {};
					if (g == null) return o;
					var A = !1;
					t = De(t, function(P) {
						return P = Or(P, g), A || (A = P.length > 1), P;
					}), lr(g, Pi(g), o), A && (o = er(o, 7, mc));
					for (var I = t.length; I--;) li(o, t[I]);
					return o;
				});
				function wl(g, t) {
					return An(g, Fs(Y(t)));
				}
				var Rl = Dr(function(g, t) {
					return g == null ? {} : nc(g, t);
				});
				function An(g, t) {
					if (g == null) return {};
					var o = De(Pi(g), function(A) {
						return [A];
					});
					return t = Y(t), gt(g, o, function(A, I) {
						return t(A, I[0]);
					});
				}
				function Ol(g, t, o) {
					t = Or(t, g);
					var A = -1, I = t.length;
					for (I || (I = 1, g = p); ++A < I;) {
						var P = g == null ? p : g[nr(t[A])];
						P === p && (A = I, P = o), g = hr(P) ? P.call(g) : P;
					}
					return g;
				}
				function Nl(g, t, o) {
					return g == null ? g : yp(g, t, o);
				}
				function Ml(g, t, o, A) {
					return A = typeof A == "function" ? A : p, g == null ? g : yp(g, t, o, A);
				}
				var En = _t(Te), In = _t(We);
				function Ul(g, t, o) {
					var A = pe(g), I = A || Mr(g) || $p(g);
					if (t = Y(t, 4), o == null) {
						var P = g && g.constructor;
						I ? o = A ? new P() : [] : Pe(g) ? o = hr(P) ? ip(qp(g)) : {} : o = {};
					}
					return (I ? Ve : ur)(g, function(v, _, S) {
						return t(o, v, _, S);
					}), o;
				}
				function Bl(g, t) {
					return g == null ? !0 : li(g, t);
				}
				function Hl(g, t, o) {
					return g == null ? g : ct(g, t, Ai(o));
				}
				function Wl(g, t, o, A) {
					return A = typeof A == "function" ? A : p, g == null ? g : ct(g, t, Ai(o), A);
				}
				function ap(g) {
					return g == null ? [] : Ks(g, Te(g));
				}
				function zl(g) {
					return g == null ? [] : Ks(g, We(g));
				}
				function ql(g, t, o) {
					return o === p && (o = t, t = p), o !== p && (o = sr(o), o = o === o ? o : 0), t !== p && (t = sr(t), t = t === t ? t : 0), Gr(sr(g), t, o);
				}
				function Gl(g, t, o) {
					return t = dr(t), o === p ? (o = t, t = 0) : o = dr(o), g = sr(g), Xa(g, t, o);
				}
				function Ql(g, t, o) {
					if (o && typeof o != "boolean" && Me(g, t, o) && (t = o = p), o === p && (typeof t == "boolean" ? (o = t, t = p) : typeof g == "boolean" && (o = g, g = p)), g === p && t === p ? (g = 0, t = 1) : (g = dr(g), t === p ? (t = g, g = 0) : t = dr(t)), g > t) {
						var A = g;
						g = t, t = A;
					}
					if (o || g % 1 || t % 1) {
						var I = Bg();
						return we(g + I * (t - g + v$("1e-" + ((I + "").length - 1))), t);
					}
					return ci(g, t);
				}
				var Vl = tp(function(g, t, o) {
					return t = t.toLowerCase(), g + (o ? Ln(t) : t);
				});
				function Ln(g) {
					return Ui(Fe(g).toLowerCase());
				}
				function Dn(g) {
					return g = Fe(g), g && g.replace(Yn, M$).replace(f$, "");
				}
				function kl(g, t, o) {
					g = Fe(g), t = Ke(t);
					var A = g.length;
					o = o === p ? A : Gr(se(o), 0, A);
					var I = o;
					return o -= t.length, o >= 0 && g.slice(o, I) == t;
				}
				function Kl(g) {
					return g = Fe(g), g && wn.test(g) ? g.replace(ki, U$) : g;
				}
				function Jl(g) {
					return g = Fe(g), g && Bn.test(g) ? g.replace(Cs, "\\$&") : g;
				}
				var Xl = tp(function(g, t, o) {
					return g + (o ? "-" : "") + t.toLowerCase();
				}), Zl = tp(function(g, t, o) {
					return g + (o ? " " : "") + t.toLowerCase();
				}), Yl = Pt("toLowerCase");
				function jl(g, t, o) {
					g = Fe(g), t = se(t);
					var A = t ? ep(g) : 0;
					if (!t || A >= t) return g;
					var I = (t - A) / 2;
					return ts(kp(I), o) + g + ts(Vp(I), o);
				}
				function ef(g, t, o) {
					g = Fe(g), t = se(t);
					var A = t ? ep(g) : 0;
					return t && A < t ? g + ts(t - A, o) : g;
				}
				function rf(g, t, o) {
					g = Fe(g), t = se(t);
					var A = t ? ep(g) : 0;
					return t && A < t ? ts(t - A, o) + g : g;
				}
				function pf(g, t, o) {
					return o || t == null ? t = 0 : t && (t = +t), aa(Fe(g).replace(ws, ""), t || 0);
				}
				function sf(g, t, o) {
					return (o ? Me(g, t, o) : t === p) ? t = 1 : t = se(t), oi(Fe(g), t);
				}
				function gf() {
					var g = arguments, t = Fe(g[0]);
					return g.length < 3 ? t : t.replace(g[1], g[2]);
				}
				var tf = tp(function(g, t, o) {
					return g + (o ? "_" : "") + t.toLowerCase();
				});
				function nf(g, t, o) {
					return o && typeof o != "number" && Me(g, t, o) && (t = o = p), o = o === p ? Ge : o >>> 0, o ? (g = Fe(g), g && (typeof t == "string" || t != null && !Ri(t)) && (t = Ke(t), !t && jr(g)) ? Nr(gr(g), 0, o) : g.split(t, o)) : [];
				}
				var $f = tp(function(g, t, o) {
					return g + (o ? " " : "") + Ui(t);
				});
				function af(g, t, o) {
					return g = Fe(g), o = o == null ? 0 : Gr(se(o), 0, g.length), t = Ke(t), g.slice(o, o + t.length) == t;
				}
				function cf(g, t, o) {
					var A = D.templateSettings;
					o && Me(g, t, o) && (t = p), g = Fe(g), t = Oi({}, t, A, Tt);
					var I = Oi({}, t.imports, A.imports, Tt), P = Te(I), v = Ks(I, P);
					Ve(P, function(X) {
						if (Ji.test(X)) throw new ee(u);
					});
					var _, S, N = 0, R = t.interpolate || bp, B = "__p += '", z = Xs((t.escape || bp).source + "|" + R.source + "|" + (R === Ki ? Vn : bp).source + "|" + (t.evaluate || bp).source + "|$", "g"), G = "//# sourceURL=" + (fe.call(t, "sourceURL") ? (t.sourceURL + "").replace(/\s/g, " ") : "lodash.templateSources[" + ++L$ + "]") + `
`;
					g.replace(z, function(X, Ee, ae, Ue, fr, Ur) {
						return ae || (ae = Ue), B += g.slice(N, Ur).replace(jn, B$), Ee && (_ = !0, B += `' +
__e(` + Ee + `) +
'`), fr && (S = !0, B += `';
` + fr + `;
__p += '`), ae && (B += `' +
((__t = (` + ae + `)) == null ? '' : __t) +
'`), N = Ur + X.length, X;
					}), B += `';
`;
					var J = fe.call(t, "variable") && t.variable;
					if (!J) B = `with (obj) {
` + B + `
}
`;
					else if (Ji.test(J)) throw new ee(l);
					B = (S ? B.replace(xn, "") : B).replace(Sn, "$1").replace(bn, "$1;"), B = "function(" + (J || "obj") + `) {
` + (J ? "" : `obj || (obj = {});
`) + "var __t, __p = ''" + (_ ? ", __e = _.escape" : "") + (S ? `, __j = Array.prototype.join;
function print() { __p += __j.call(arguments, '') }
` : `;
`) + B + `return __p
}`;
					var re = hn(function() {
						return le(P, G + "return " + B).apply(p, v);
					});
					if (re.source = B, wi(re)) throw re;
					return re;
				}
				function of(g) {
					return Fe(g).toLowerCase();
				}
				function uf(g) {
					return Fe(g).toUpperCase();
				}
				function lf(g, t, o) {
					if (g = Fe(g), g && (o || t === p)) return Tg(g);
					if (!g || !(t = Ke(t))) return g;
					var A = gr(g), I = gr(t);
					return Nr(A, xg(A, I), Sg(A, I) + 1).join("");
				}
				function ff(g, t, o) {
					if (g = Fe(g), g && (o || t === p)) return g.slice(0, Cg(g) + 1);
					if (!g || !(t = Ke(t))) return g;
					var A = gr(g);
					return Nr(A, 0, Sg(A, gr(t)) + 1).join("");
				}
				function Ff(g, t, o) {
					if (g = Fe(g), g && (o || t === p)) return g.replace(ws, "");
					if (!g || !(t = Ke(t))) return g;
					var A = gr(g);
					return Nr(A, xg(A, gr(t))).join("");
				}
				function Af(g, t) {
					var o = Oe, A = be;
					if (Pe(t)) {
						var I = "separator" in t ? t.separator : I;
						o = "length" in t ? se(t.length) : o, A = "omission" in t ? Ke(t.omission) : A;
					}
					g = Fe(g);
					var P = g.length;
					if (jr(g)) {
						var v = gr(g);
						P = v.length;
					}
					if (o >= P) return g;
					var _ = o - ep(A);
					if (_ < 1) return A;
					var S = v ? Nr(v, 0, _).join("") : g.slice(0, _);
					if (I === p) return S + A;
					if (v && (_ += S.length - _), Ri(I)) {
						if (g.slice(_).search(I)) {
							var N, R = S;
							for (I.global || (I = Xs(I.source, Fe(Xi.exec(I)) + "g")), I.lastIndex = 0; N = I.exec(R);) var B = N.index;
							S = S.slice(0, B === p ? _ : B);
						}
					} else if (g.indexOf(Ke(I), _) != _) {
						var z = S.lastIndexOf(I);
						z > -1 && (S = S.slice(0, z));
					}
					return S + A;
				}
				function Ef(g) {
					return g = Fe(g), g && Cn.test(g) ? g.replace(Vi, V$) : g;
				}
				var If = tp(function(g, t, o) {
					return g + (o ? " " : "") + t.toUpperCase();
				}), Ui = Pt("toUpperCase");
				function Pn(g, t, o) {
					return g = Fe(g), t = o ? p : t, t === p ? W$(g) ? J$(g) : C$(g) : g.match(t) || [];
				}
				var hn = ge(function(g, t) {
					try {
						return Qe(g, p, t);
					} catch (o) {
						return wi(o) ? o : new ee(o);
					}
				}), Lf = Dr(function(g, t) {
					return Ve(t, function(o) {
						o = nr(o), or(g, o, bi(g[o], g));
					}), g;
				});
				function Df(g) {
					var t = g == null ? 0 : g.length, o = Y();
					return g = t ? De(g, function(A) {
						if (typeof A[1] != "function") throw new Ye(F);
						return [o(A[0]), A[1]];
					}) : [], ge(function(A) {
						for (var I = -1; ++I < t;) {
							var P = g[I];
							if (Qe(P[0], this, A)) return Qe(P[1], this, A);
						}
					});
				}
				function Pf(g) {
					return Qa(er(g, h));
				}
				function Bi(g) {
					return function() {
						return g;
					};
				}
				function hf(g, t) {
					return g == null || g !== g ? t : g;
				}
				var df = dt(), vf = dt(!0);
				function ze(g) {
					return g;
				}
				function Hi(g) {
					return Yg(typeof g == "function" ? g : er(g, h));
				}
				function yf(g) {
					return et(er(g, h));
				}
				function mf(g, t) {
					return pt(g, er(t, h));
				}
				var _f = ge(function(g, t) {
					return function(o) {
						return dp(o, g, t);
					};
				}), Tf = ge(function(g, t) {
					return function(o) {
						return dp(g, o, t);
					};
				});
				function Wi(g, t, o) {
					var A = Te(t), I = jp(t, A);
					o == null && !(Pe(t) && (I.length || !A.length)) && (o = t, t = g, g = this, I = jp(t, Te(t)));
					var P = !(Pe(o) && "chain" in o) || !!o.chain, v = hr(g);
					return Ve(I, function(_) {
						var S = t[_];
						g[_] = S, v && (g.prototype[_] = function() {
							var N = this.__chain__;
							if (P || N) {
								var R = g(this.__wrapped__);
								return (R.__actions__ = Be(this.__actions__)).push({
									func: S,
									args: arguments,
									thisArg: g
								}), R.__chain__ = N, R;
							}
							return S.apply(g, xr([this.value()], arguments));
						});
					}), g;
				}
				function xf() {
					return _e._ === this && (_e._ = ea), this;
				}
				function zi() {}
				function Sf(g) {
					return g = se(g), ge(function(t) {
						return st(t, g);
					});
				}
				var bf = Ii(De), Cf = Ii(dg), wf = Ii(qs);
				function dn(g) {
					return yi(g) ? Gs(nr(g)) : $c(g);
				}
				function Rf(g) {
					return function(t) {
						return g == null ? p : Qr(g, t);
					};
				}
				var Of = yt(), Nf = yt(!0);
				function qi() {
					return [];
				}
				function Gi() {
					return !1;
				}
				function Mf() {
					return {};
				}
				function Uf() {
					return "";
				}
				function Bf() {
					return !0;
				}
				function Hf(g, t) {
					if (g = se(g), g < 1 || g > mr) return [];
					var o = Ge, A = we(g, Ge);
					t = Y(t), g -= Ge;
					for (var I = ks(A, t); ++o < g;) t(o);
					return I;
				}
				function Wf(g) {
					return pe(g) ? De(g, nr) : Je(g) ? [g] : Be(Wt(Fe(g)));
				}
				function zf(g) {
					var t = ++Y$;
					return Fe(g) + t;
				}
				var qf = gs(function(g, t) {
					return g + t;
				}, 0), Gf = Li("ceil"), Qf = gs(function(g, t) {
					return g / t;
				}, 1), Vf = Li("floor");
				function kf(g) {
					return g && g.length ? Yp(g, ze, ii) : p;
				}
				function Kf(g, t) {
					return g && g.length ? Yp(g, Y(t, 2), ii) : p;
				}
				function Jf(g) {
					return mg(g, ze);
				}
				function Xf(g, t) {
					return mg(g, Y(t, 2));
				}
				function Zf(g) {
					return g && g.length ? Yp(g, ze, $i) : p;
				}
				function Yf(g, t) {
					return g && g.length ? Yp(g, Y(t, 2), $i) : p;
				}
				var jf = gs(function(g, t) {
					return g * t;
				}, 1), eF = Li("round"), rF = gs(function(g, t) {
					return g - t;
				}, 0);
				function pF(g) {
					return g && g.length ? Vs(g, ze) : 0;
				}
				function sF(g, t) {
					return g && g.length ? Vs(g, Y(t, 2)) : 0;
				}
				return D.after = yu, D.ary = Yt, D.assign = ul, D.assignIn = ln, D.assignInWith = fn, D.assignWith = Oi, D.at = ll, D.before = jt, D.bind = bi, D.bindAll = Lf, D.bindKey = en, D.castArray = Mu, D.chain = Jt, D.chunk = Qc, D.compact = Vc, D.concat = kc, D.cond = Df, D.conforms = Pf, D.constant = Bi, D.countBy = pu, D.create = fl, D.curry = rn, D.curryRight = pn, D.debounce = sn, D.defaults = Fl, D.defaultsDeep = Al, D.defer = mu, D.delay = _u, D.difference = Kc, D.differenceBy = Jc, D.differenceWith = Xc, D.drop = Zc, D.dropRight = Yc, D.dropRightWhile = jc, D.dropWhile = eo, D.fill = ro, D.filter = iu, D.flatMap = nu, D.flatMapDeep = $u, D.flatMapDepth = au, D.flatten = Qt, D.flattenDeep = po, D.flattenDepth = so, D.flip = Tu, D.flow = df, D.flowRight = vf, D.fromPairs = io, D.functions = dl, D.functionsIn = vl, D.groupBy = cu, D.initial = to, D.intersection = no, D.intersectionBy = $o, D.intersectionWith = ao, D.invert = ml, D.invertBy = _l, D.invokeMap = uu, D.iteratee = Hi, D.keyBy = lu, D.keys = Te, D.keysIn = We, D.map = us, D.mapKeys = xl, D.mapValues = Sl, D.matches = yf, D.matchesProperty = mf, D.memoize = fs, D.merge = bl, D.mergeWith = Fn, D.method = _f, D.methodOf = Tf, D.mixin = Wi, D.negate = Fs, D.nthArg = Sf, D.omit = Cl, D.omitBy = wl, D.once = xu, D.orderBy = fu, D.over = bf, D.overArgs = Su, D.overEvery = Cf, D.overSome = wf, D.partial = Ci, D.partialRight = gn, D.partition = Fu, D.pick = Rl, D.pickBy = An, D.property = dn, D.propertyOf = Rf, D.pull = lo, D.pullAll = kt, D.pullAllBy = fo, D.pullAllWith = Fo, D.pullAt = Ao, D.range = Of, D.rangeRight = Nf, D.rearg = bu, D.reject = Iu, D.remove = Eo, D.rest = Cu, D.reverse = xi, D.sampleSize = Du, D.set = Nl, D.setWith = Ml, D.shuffle = Pu, D.slice = Io, D.sortBy = vu, D.sortedUniq = mo, D.sortedUniqBy = _o, D.split = nf, D.spread = wu, D.tail = To, D.take = xo, D.takeRight = So, D.takeRightWhile = bo, D.takeWhile = Co, D.tap = ko, D.throttle = Ru, D.thru = os, D.toArray = cn, D.toPairs = En, D.toPairsIn = In, D.toPath = Wf, D.toPlainObject = un, D.transform = Ul, D.unary = Ou, D.union = wo, D.unionBy = Ro, D.unionWith = Oo, D.uniq = No, D.uniqBy = Mo, D.uniqWith = Uo, D.unset = Bl, D.unzip = Si, D.unzipWith = Kt, D.update = Hl, D.updateWith = Wl, D.values = ap, D.valuesIn = zl, D.without = Bo, D.words = Pn, D.wrap = Nu, D.xor = Ho, D.xorBy = Wo, D.xorWith = zo, D.zip = qo, D.zipObject = Go, D.zipObjectDeep = Qo, D.zipWith = Vo, D.entries = En, D.entriesIn = In, D.extend = ln, D.extendWith = fn, Wi(D, D), D.add = qf, D.attempt = hn, D.camelCase = Vl, D.capitalize = Ln, D.ceil = Gf, D.clamp = ql, D.clone = Uu, D.cloneDeep = Hu, D.cloneDeepWith = Wu, D.cloneWith = Bu, D.conformsTo = zu, D.deburr = Dn, D.defaultTo = hf, D.divide = Qf, D.endsWith = kl, D.eq = $r, D.escape = Kl, D.escapeRegExp = Jl, D.every = su, D.find = gu, D.findIndex = qt, D.findKey = El, D.findLast = tu, D.findLastIndex = Gt, D.findLastKey = Il, D.floor = Vf, D.forEach = Xt, D.forEachRight = Zt, D.forIn = Ll, D.forInRight = Dl, D.forOwn = Pl, D.forOwnRight = hl, D.get = Ni, D.gt = qu, D.gte = Gu, D.has = yl, D.hasIn = Mi, D.head = Vt, D.identity = ze, D.includes = ou, D.indexOf = go, D.inRange = Gl, D.invoke = Tl, D.isArguments = Kr, D.isArray = pe, D.isArrayBuffer = Qu, D.isArrayLike = He, D.isArrayLikeObject = de, D.isBoolean = Vu, D.isBuffer = Mr, D.isDate = ku, D.isElement = Ku, D.isEmpty = Ju, D.isEqual = Xu, D.isEqualWith = Zu, D.isError = wi, D.isFinite = Yu, D.isFunction = hr, D.isInteger = tn, D.isLength = As, D.isMap = nn, D.isMatch = ju, D.isMatchWith = el, D.isNaN = rl, D.isNative = pl, D.isNil = il, D.isNull = sl, D.isNumber = $n, D.isObject = Pe, D.isObjectLike = he, D.isPlainObject = xp, D.isRegExp = Ri, D.isSafeInteger = gl, D.isSet = an, D.isString = Es, D.isSymbol = Je, D.isTypedArray = $p, D.isUndefined = tl, D.isWeakMap = nl, D.isWeakSet = $l, D.join = co, D.kebabCase = Xl, D.last = pr, D.lastIndexOf = oo, D.lowerCase = Zl, D.lowerFirst = Yl, D.lt = al, D.lte = cl, D.max = kf, D.maxBy = Kf, D.mean = Jf, D.meanBy = Xf, D.min = Zf, D.minBy = Yf, D.stubArray = qi, D.stubFalse = Gi, D.stubObject = Mf, D.stubString = Uf, D.stubTrue = Bf, D.multiply = jf, D.nth = uo, D.noConflict = xf, D.noop = zi, D.now = ls, D.pad = jl, D.padEnd = ef, D.padStart = rf, D.parseInt = pf, D.random = Ql, D.reduce = Au, D.reduceRight = Eu, D.repeat = sf, D.replace = gf, D.result = Ol, D.round = eF, D.runInContext = x, D.sample = Lu, D.size = hu, D.snakeCase = tf, D.some = du, D.sortedIndex = Lo, D.sortedIndexBy = Do, D.sortedIndexOf = Po, D.sortedLastIndex = ho, D.sortedLastIndexBy = vo, D.sortedLastIndexOf = yo, D.startCase = $f, D.startsWith = af, D.subtract = rF, D.sum = pF, D.sumBy = sF, D.template = cf, D.times = Hf, D.toFinite = dr, D.toInteger = se, D.toLength = on, D.toLower = of, D.toNumber = sr, D.toSafeInteger = ol, D.toString = Fe, D.toUpper = uf, D.trim = lf, D.trimEnd = ff, D.trimStart = Ff, D.truncate = Af, D.unescape = Ef, D.uniqueId = zf, D.upperCase = If, D.upperFirst = Ui, D.each = Xt, D.eachRight = Zt, D.first = Vt, Wi(D, (function() {
					var g = {};
					return ur(D, function(t, o) {
						fe.call(D.prototype, o) || (g[o] = t);
					}), g;
				})(), { chain: !1 }), D.VERSION = i, Ve([
					"bind",
					"bindKey",
					"curry",
					"curryRight",
					"partial",
					"partialRight"
				], function(g) {
					D[g].placeholder = D;
				}), Ve(["drop", "take"], function(g, t) {
					$e.prototype[g] = function(o) {
						o = o === p ? 1 : me(se(o), 0);
						var A = this.__filtered__ && !t ? new $e(this) : this.clone();
						return A.__filtered__ ? A.__takeCount__ = we(o, A.__takeCount__) : A.__views__.push({
							size: we(o, Ge),
							type: g + (A.__dir__ < 0 ? "Right" : "")
						}), A;
					}, $e.prototype[g + "Right"] = function(o) {
						return this.reverse()[g](o).reverse();
					};
				}), Ve([
					"filter",
					"map",
					"takeWhile"
				], function(g, t) {
					var o = t + 1, A = o == qe || o == Ls;
					$e.prototype[g] = function(I) {
						var P = this.clone();
						return P.__iteratees__.push({
							iteratee: Y(I, 3),
							type: o
						}), P.__filtered__ = P.__filtered__ || A, P;
					};
				}), Ve(["head", "last"], function(g, t) {
					var o = "take" + (t ? "Right" : "");
					$e.prototype[g] = function() {
						return this[o](1).value()[0];
					};
				}), Ve(["initial", "tail"], function(g, t) {
					var o = "drop" + (t ? "" : "Right");
					$e.prototype[g] = function() {
						return this.__filtered__ ? new $e(this) : this[o](1);
					};
				}), $e.prototype.compact = function() {
					return this.filter(ze);
				}, $e.prototype.find = function(g) {
					return this.filter(g).head();
				}, $e.prototype.findLast = function(g) {
					return this.reverse().find(g);
				}, $e.prototype.invokeMap = ge(function(g, t) {
					return typeof g == "function" ? new $e(this) : this.map(function(o) {
						return dp(o, g, t);
					});
				}), $e.prototype.reject = function(g) {
					return this.filter(Fs(Y(g)));
				}, $e.prototype.slice = function(g, t) {
					g = se(g);
					var o = this;
					return o.__filtered__ && (g > 0 || t < 0) ? new $e(o) : (g < 0 ? o = o.takeRight(-g) : g && (o = o.drop(g)), t !== p && (t = se(t), o = t < 0 ? o.dropRight(-t) : o.take(t - g)), o);
				}, $e.prototype.takeRightWhile = function(g) {
					return this.reverse().takeWhile(g).reverse();
				}, $e.prototype.toArray = function() {
					return this.take(Ge);
				}, ur($e.prototype, function(g, t) {
					var o = /^(?:filter|find|map|reject)|While$/.test(t), A = /^(?:head|last)$/.test(t), I = D[A ? "take" + (t == "last" ? "Right" : "") : t], P = A || /^find/.test(t);
					I && (D.prototype[t] = function() {
						var v = this.__wrapped__, _ = A ? [1] : arguments, S = v instanceof $e, N = _[0], R = S || pe(v), B = function(Ee) {
							var ae = I.apply(D, xr([Ee], _));
							return A && z ? ae[0] : ae;
						};
						R && o && typeof N == "function" && N.length != 1 && (S = R = !1);
						var z = this.__chain__, G = !!this.__actions__.length, J = P && !z, re = S && !G;
						if (!P && R) {
							v = re ? v : new $e(this);
							var X = g.apply(v, _);
							return X.__actions__.push({
								func: os,
								args: [B],
								thisArg: p
							}), new je(X, z);
						}
						return J && re ? g.apply(this, _) : (X = this.thru(B), J ? A ? X.value()[0] : X.value() : X);
					});
				}), Ve([
					"pop",
					"push",
					"shift",
					"sort",
					"splice",
					"unshift"
				], function(g) {
					var t = Mp[g], o = /^(?:push|sort|unshift)$/.test(g) ? "tap" : "thru", A = /^(?:pop|shift)$/.test(g);
					D.prototype[g] = function() {
						var I = arguments;
						if (A && !this.__chain__) {
							var P = this.value();
							return t.apply(pe(P) ? P : [], I);
						}
						return this[o](function(v) {
							return t.apply(pe(v) ? v : [], I);
						});
					};
				}), ur($e.prototype, function(g, t) {
					var o = D[t];
					if (o) {
						var A = o.name + "";
						fe.call(sp, A) || (sp[A] = []), sp[A].push({
							name: t,
							func: o
						});
					}
				}), sp[is(p, W).name] = [{
					name: "wrapper",
					func: p
				}], $e.prototype.clone = Aa, $e.prototype.reverse = Ea, $e.prototype.value = Ia, D.prototype.at = Ko, D.prototype.chain = Jo, D.prototype.commit = Xo, D.prototype.next = Zo, D.prototype.plant = jo, D.prototype.reverse = eu, D.prototype.toJSON = D.prototype.valueOf = D.prototype.value = ru, D.prototype.first = D.prototype.head, Ap && (D.prototype[Ap] = Yo), D;
			})();
			typeof define == "function" && typeof define.amd == "object" && define.amd ? (_e._ = br, define(function() {
				return br;
			})) : Hr ? ((Hr.exports = br)._ = br, Bs._ = br) : _e._ = br;
		}).call(e);
	})), require_defaults = __commonJSMin(((e) => {
		Object.defineProperty(e, "__esModule", { value: !0 }), e.getDefaultTypes = e.numericTypeOrder = e.getDefaultConfig = void 0;
		const r = require_lodash(), p = {
			specifiers: [
				"const",
				"inline",
				"_stdcall",
				"extern",
				"static",
				"auto",
				"register"
			],
			charTypes: [
				"char",
				"signed char",
				"unsigned char",
				"wchar_t",
				"unsigned wchar_t",
				"char16_t",
				"unsigned char16_t",
				"char32_t",
				"unsigned char32_t"
			],
			intTypes: [
				"short",
				"short int",
				"signed short",
				"signed short int",
				"unsigned short",
				"unsigned short int",
				"int",
				"signed int",
				"unsigned",
				"unsigned int",
				"long",
				"long int",
				"long int",
				"signed long",
				"signed long int",
				"unsigned long",
				"unsigned long int",
				"long long",
				"long long int",
				"long long int",
				"signed long long",
				"signed long long int",
				"unsigned long long",
				"unsigned long long int",
				"bool"
			],
			limits: {
				char: {
					max: 127,
					min: 0,
					bytes: 1
				},
				"signed char": {
					max: 127,
					min: -128,
					bytes: 1
				},
				"unsigned char": {
					max: 255,
					min: 0,
					bytes: 1
				},
				wchar_t: {
					max: 2147483647,
					min: -2147483648,
					bytes: 4
				},
				"unsigned wchar_t": {
					max: 4294967295,
					min: 0,
					bytes: 4
				},
				char16_t: {
					max: 32767,
					min: -32768,
					bytes: 4
				},
				"unsigned char16_t": {
					max: 65535,
					min: 0,
					bytes: 4
				},
				char32_t: {
					max: 2147483647,
					min: -2147483648,
					bytes: 4
				},
				"unsigned char32_t": {
					max: 4294967295,
					min: 0,
					bytes: 4
				},
				short: {
					max: 32767,
					min: -32768,
					bytes: 2
				},
				"unsigned short": {
					max: 65535,
					min: 0,
					bytes: 2
				},
				int: {
					max: 2147483647,
					min: -2147483648,
					bytes: 4
				},
				unsigned: {
					max: 4294967295,
					min: 0,
					bytes: 4
				},
				long: {
					max: 2147483647,
					min: -2147483648,
					bytes: 4
				},
				"unsigned long": {
					max: 4294967295,
					min: 0,
					bytes: 4
				},
				"long long": {
					max: 0x8000000000000000,
					min: -0x8000000000000000,
					bytes: 8
				},
				"unsigned long long": {
					max: 0x10000000000000000,
					min: 0,
					bytes: 8
				},
				float: {
					max: 340282346638529e24,
					min: -340282346638529e24,
					bytes: 4
				},
				double: {
					max: Infinity,
					min: -Infinity,
					bytes: 8
				},
				pointer: {
					max: void 0,
					min: void 0,
					bytes: 4
				},
				bool: {
					max: 1,
					min: 0,
					bytes: 1
				}
			},
			loadedLibraries: []
		};
		function i() {
			return r.cloneDeep(p);
		}
		e.getDefaultConfig = i, p.limits["short int"] = p.limits.short, p.limits["signed short"] = p.limits.short, p.limits["signed short int"] = p.limits.short, p.limits["unsigned short int"] = p.limits["unsigned short"], p.limits["signed int"] = p.limits.int, p.limits["unsigned int"] = p.limits.unsigned, p.limits["long int"] = p.limits.long, p.limits["long int"] = p.limits.long, p.limits["signed long"] = p.limits.long, p.limits["signed long int"] = p.limits.long, p.limits["unsigned long int"] = p.limits["unsigned long"], p.limits["long long int"] = p.limits["long long"], p.limits["long long int"] = p.limits["long long"], p.limits["signed long long"] = p.limits["long long"], p.limits["signed long long int"] = p.limits["long long"], p.limits["unsigned long long int"] = p.limits["unsigned long long"], e.numericTypeOrder = [
			"char",
			"signed char",
			"short",
			"short int",
			"signed short",
			"signed short int",
			"int",
			"signed int",
			"long",
			"long int",
			"long int",
			"signed long",
			"signed long int",
			"long long",
			"long long int",
			"long long int",
			"signed long long",
			"signed long long int",
			"float",
			"double"
		];
		const n = { handlers: {
			"o(*)": { default(l, u, f) {
				if (!l.isNumericType(f)) l.raiseException(l.makeTypeString(u.t) + " does not support * on " + l.makeTypeString(f.t));
				else if (!l.isNumericType(u)) l.raiseException(l.makeTypeString(u.t) + " does not support * on " + l.makeTypeString(f.t));
				else {
					const E = l.booleanToNumber(u.v) * l.booleanToNumber(f.v), L = l.promoteNumeric(u.t, f.t);
					return l.val(L, E);
				}
			} },
			"o(/)": { default(l, u, f) {
				if (!l.isNumericType(f)) l.raiseException(l.makeTypeString(u.t) + " does not support / on " + l.makeTypeString(f.t));
				else if (!l.isNumericType(u)) l.raiseException(l.makeTypeString(u.t) + " does not support / on " + l.makeTypeString(f.t));
				else {
					let E = l.booleanToNumber(u.v) / l.booleanToNumber(f.v);
					l.isIntegerType(u.t) && l.isIntegerType(f.t) && (E = Math.floor(E));
					const L = l.promoteNumeric(u.t, f.t);
					return l.val(L, E);
				}
			} },
			"o(%)": { default(l, u, f) {
				if (!l.isNumericType(f) || !l.isIntegerType(u) || !l.isIntegerType(f)) l.raiseException(l.makeTypeString(u.t) + " does not support % on " + l.makeTypeString(f.t));
				else {
					const E = l.booleanToNumber(u.v) % l.booleanToNumber(f.v), L = l.promoteNumeric(u.t, f.t);
					return l.val(L, E);
				}
			} },
			"o(+)": { default(l, u, f) {
				if (f === void 0) return u;
				if (l.isArrayType(f)) {
					const E = l.cast(l.intTypeLiteral, u).v;
					return l.val(f.t, l.makeArrayPointerValue(f.v.target, f.v.position + E));
				} else if (!l.isNumericType(u) || !l.isNumericType(f)) l.raiseException(l.makeTypeString(u.t) + " does not support + on " + l.makeTypeString(f.t));
				else {
					const E = l.booleanToNumber(u.v) + l.booleanToNumber(f.v), L = l.promoteNumeric(u.t, f.t);
					return l.val(L, E);
				}
			} },
			"o(-)": { default(l, u, f) {
				let E;
				if (f === void 0) return E = u.v > 0 ? l.getSignedType(u.t) : u.t, l.val(E, -u.v);
				if (!l.isNumericType(u) || !l.isNumericType(f)) l.raiseException(l.makeTypeString(u.t) + " does not support - on " + l.makeTypeString(f.t));
				else {
					const L = l.booleanToNumber(u.v) - l.booleanToNumber(f.v);
					return E = l.promoteNumeric(u.t, f.t), l.val(E, L);
				}
			} },
			"o(<<)": { default(l, u, f) {
				if (!l.isNumericType(f) || !l.isIntegerType(u) || !l.isIntegerType(f)) l.raiseException(l.makeTypeString(u.t) + " does not support << on " + l.makeTypeString(f.t));
				else {
					const E = l.booleanToNumber(u.v) << l.booleanToNumber(f.v), L = u.t;
					return l.val(L, E);
				}
			} },
			"o(>>)": { default(l, u, f) {
				if (!l.isNumericType(f) || !l.isIntegerType(u) || !l.isIntegerType(f)) l.raiseException(l.makeTypeString(u.t) + " does not support >> on " + l.makeTypeString(f.t));
				else {
					const E = l.booleanToNumber(u.v) >> l.booleanToNumber(f.v), L = u.t;
					return l.val(L, E);
				}
			} },
			"o(<)": { default(l, u, f) {
				if (!l.isNumericType(u) || !l.isNumericType(f)) l.raiseException(l.makeTypeString(u.t) + " does not support < on " + l.makeTypeString(f.t));
				else {
					const E = l.booleanToNumber(u.v) < l.booleanToNumber(f.v), L = l.boolTypeLiteral;
					return l.val(L, E);
				}
			} },
			"o(<=)": { default(l, u, f) {
				if (!l.isNumericType(u) || !l.isNumericType(f)) l.raiseException(l.makeTypeString(u.t) + " does not support <= on " + l.makeTypeString(f.t));
				else {
					const E = l.booleanToNumber(u.v) <= l.booleanToNumber(f.v), L = l.boolTypeLiteral;
					return l.val(L, E);
				}
			} },
			"o(>)": { default(l, u, f) {
				if (!l.isNumericType(u) || !l.isNumericType(f)) l.raiseException(l.makeTypeString(u.t) + " does not support > on " + l.makeTypeString(f.t));
				else {
					const E = l.booleanToNumber(u.v) > l.booleanToNumber(f.v), L = l.boolTypeLiteral;
					return l.val(L, E);
				}
			} },
			"o(>=)": { default(l, u, f) {
				if (!l.isNumericType(u) || !l.isNumericType(f)) l.raiseException(l.makeTypeString(u.t) + " does not support >= on " + l.makeTypeString(f.t));
				else {
					const E = l.booleanToNumber(u.v) >= l.booleanToNumber(f.v), L = l.boolTypeLiteral;
					return l.val(L, E);
				}
			} },
			"o(==)": { default(l, u, f) {
				if (!l.isNumericType(u) || !l.isNumericType(f)) l.raiseException(l.makeTypeString(u.t) + " does not support == on " + l.makeTypeString(f.t));
				else {
					const E = l.booleanToNumber(u.v) === l.booleanToNumber(f.v), L = l.boolTypeLiteral;
					return l.val(L, E);
				}
			} },
			"o(!=)": { default(l, u, f) {
				if (!l.isNumericType(u) || !l.isNumericType(f)) l.raiseException(l.makeTypeString(u.t) + " does not support != on " + l.makeTypeString(f.t));
				else {
					const E = l.booleanToNumber(u.v) !== l.booleanToNumber(f.v), L = l.boolTypeLiteral;
					return l.val(L, E);
				}
			} },
			"o(&)": { default(l, u, f) {
				let E;
				if (f === void 0) return "array" in u ? l.val(l.arrayPointerType(u.t, u.array.length), l.makeArrayPointerValue(u.array, u.arrayIndex)) : (E = l.normalPointerType(u.t), l.val(E, l.makeNormalPointerValue(u)));
				if (!l.isIntegerType(u) || !l.isNumericType(f) || !l.isIntegerType(f)) l.raiseException(l.makeTypeString(u.t) + " does not support & on " + l.makeTypeString(f.t));
				else {
					const L = l.booleanToNumber(u.v) & l.booleanToNumber(f.v), h = l.promoteNumeric(u.t, f.t);
					return l.val(h, L);
				}
			} },
			"o(^)": { default(l, u, f) {
				if (!l.isNumericType(f) || !l.isIntegerType(u) || !l.isIntegerType(f)) l.raiseException(l.makeTypeString(u.t) + " does not support ^ on " + l.makeTypeString(f.t));
				else {
					const E = l.booleanToNumber(u.v) ^ l.booleanToNumber(f.v), L = l.promoteNumeric(u.t, f.t);
					return l.val(L, E);
				}
			} },
			"o(|)": { default(l, u, f) {
				if (!l.isNumericType(f) || !l.isIntegerType(u) || !l.isIntegerType(f)) l.raiseException(l.makeTypeString(u.t) + " does not support | on " + l.makeTypeString(f.t));
				else {
					const E = l.booleanToNumber(u.v) | l.booleanToNumber(f.v), L = l.promoteNumeric(u.t, f.t);
					return l.val(L, E);
				}
			} },
			"o(,)": { default(l, u, f) {
				return f;
			} },
			"o(=)": { default(l, u, f) {
				if (u.left) return u.v = l.cast(u.t, f).v, u;
				l.raiseException(l.makeValString(u) + " is not a left value");
			} },
			"o(+=)": { default(l, u, f) {
				return f = n.handlers["o(+)"].default(l, u, f), n.handlers["o(=)"].default(l, u, f);
			} },
			"o(-=)": { default(l, u, f) {
				return f = n.handlers["o(-)"].default(l, u, f), n.handlers["o(=)"].default(l, u, f);
			} },
			"o(*=)": { default(l, u, f) {
				return f = n.handlers["o(*)"].default(l, u, f), n.handlers["o(=)"].default(l, u, f);
			} },
			"o(/=)": { default(l, u, f) {
				return f = n.handlers["o(/)"].default(l, u, f), n.handlers["o(=)"].default(l, u, f);
			} },
			"o(%=)": { default(l, u, f) {
				return f = n.handlers["o(%)"].default(l, u, f), n.handlers["o(=)"].default(l, u, f);
			} },
			"o(<<=)": { default(l, u, f) {
				return f = n.handlers["o(<<)"].default(l, u, f), n.handlers["o(=)"].default(l, u, f);
			} },
			"o(>>=)": { default(l, u, f) {
				return f = n.handlers["o(>>)"].default(l, u, f), n.handlers["o(=)"].default(l, u, f);
			} },
			"o(&=)": { default(l, u, f) {
				return f = n.handlers["o(&)"].default(l, u, f), n.handlers["o(=)"].default(l, u, f);
			} },
			"o(^=)": { default(l, u, f) {
				return f = n.handlers["o(^)"].default(l, u, f), n.handlers["o(=)"].default(l, u, f);
			} },
			"o(|=)": { default(l, u, f) {
				return f = n.handlers["o(|)"].default(l, u, f), n.handlers["o(=)"].default(l, u, f);
			} },
			"o(++)": { default(l, u, f) {
				if (!l.isNumericType(u)) l.raiseException(l.makeTypeString(u.t) + " does not support increment");
				else if (!u.left) l.raiseException(l.makeValString(u) + " is not a left value");
				else if (f) {
					const E = u.v;
					if (u.v = l.booleanToNumber(u.v) + 1, l.inrange(u.t, u.v, `overflow during post-increment ${l.makeValString(u)}`)) return u.v = l.ensureUnsigned(u.t, u.v), l.val(u.t, E);
				} else if (u.v = l.booleanToNumber(u.v) + 1, l.inrange(u.t, u.v, `overflow during pre-increment ${l.makeValString(u)}`)) return u.v = l.ensureUnsigned(u.t, u.v), u;
			} },
			"o(--)": { default(l, u, f) {
				let E;
				if (!l.isNumericType(u)) l.raiseException(l.makeTypeString(u.t) + " does not support decrement");
				else if (!u.left) l.raiseException(l.makeValString(u) + " is not a left value");
				else if (f) {
					if (E = u.v, u.v = l.booleanToNumber(u.v) - 1, l.inrange(u.t, u.v, "overflow during post-decrement")) return u.v = l.ensureUnsigned(u.t, u.v), l.val(u.t, E);
				} else if (u.v = l.booleanToNumber(u.v) - 1, E = u.v, l.inrange(u.t, u.v, "overflow during pre-decrement")) return u.v = l.ensureUnsigned(u.t, u.v), u;
			} },
			"o(~)": { default(l, u) {
				l.isIntegerType(u.t) || l.raiseException(l.makeTypeString(u.t) + " does not support ~ on itself");
				const f = ~u.v, E = l.promoteNumeric(u.t, l.intTypeLiteral);
				return l.val(E, f);
			} },
			"o(!)": { default(l, u) {
				l.isIntegerType(u.t) || l.raiseException(l.makeTypeString(u.t) + " does not support ! on itself");
				const f = u.v ? 0 : 1, E = u.t;
				return l.val(E, f);
			} }
		} }, $ = { global: { handlers: {} } };
		function F() {
			return r.cloneDeep($);
		}
		e.getDefaultTypes = F, $["(char)"] = n, $["(signed char)"] = n, $["(unsigned char)"] = n, $["(short)"] = n, $["(short int)"] = n, $["(signed short)"] = n, $["(signed short int)"] = n, $["(unsigned short)"] = n, $["(unsigned short int)"] = n, $["(int)"] = n, $["(signed int)"] = n, $["(unsigned)"] = n, $["(unsigned int)"] = n, $["(long)"] = n, $["(long int)"] = n, $["(long int)"] = n, $["(signed long)"] = n, $["(signed long int)"] = n, $["(unsigned long)"] = n, $["(unsigned long int)"] = n, $["(long long)"] = n, $["(long long int)"] = n, $["(long long int)"] = n, $["(signed long long)"] = n, $["(signed long long int)"] = n, $["(unsigned long long)"] = n, $["(unsigned long long int)"] = n, $["(float)"] = n, $["(double)"] = n, $["(bool)"] = n, $.pointer = { handlers: {
			"o(==)": { default(l, u, f) {
				let E = !1;
				if (l.isPointerType(u) && l.isPointerType(f)) {
					l.isTypeEqualTo(u.t, f.t) && (l.isArrayType(u) && l.isArrayType(f) ? E = u.v.target === f.v.target && (u.v.target === null || u.v.position === f.v.position) : E = u.v.target === f.v.target);
					const L = l.boolTypeLiteral;
					return l.val(L, E);
				} else l.raiseException(l.makeTypeString(u.t) + " does not support == on " + l.makeTypeString(f.t));
			} },
			"o(!=)": { default(l, u, f) {
				return !l.types.pointer.handlers["=="].default(l, u, f);
			} },
			"o(,)": { default(l, u, f) {
				return f;
			} },
			"o(=)": { default(l, u, f) {
				u.left || l.raiseException(l.makeValString(u) + " is not a left value");
				const E = l.cast(u.t, f);
				return u.t = E.t, u.v = E.v, u;
			} },
			"o(&)": { default(l, u, f) {
				if (f === void 0) if (l.isArrayElementType(u)) {
					if (u.array) return l.val(l.arrayPointerType(u.t, u.array.length), l.makeArrayPointerValue(u.array, u.arrayIndex));
					{
						const E = l.normalPointerType(u.t);
						return l.val(E, l.makeNormalPointerValue(u));
					}
				} else l.raiseException(l.makeTypeString(u.t) + " does not support & on " + l.makeTypeString(f.t));
				else l.raiseException("you cannot cast bitwise and on pointer");
			} },
			"o(())": { default(l, u, f, ...E) {
				if (!l.isPointerType(u) || !l.isFunctionPointerType(u)) l.raiseException(`pointer target(${l.makeValueString(u)}) is not a function`);
				else return l.types.function.handlers["o(())"].default(l, u.v.target, f, ...E);
			} }
		} }, $.function = { handlers: {
			"o(())": { default(l, u, f, ...E) {
				if (!l.isFunctionType(u)) l.raiseException(l.makeTypeString(u.t) + " does not support ()");
				else if (l.isFunctionPointerType(u) && (u = u.v.target), u.v.target === null) l.raiseException(`function ${u.v.name} does not seem to be implemented`);
				else return l.getCompatibleFunc(u.v.defineType, u.v.name, E)(l, f, ...E);
			} },
			"o(&)": { default(l, u, f) {
				if (f === void 0) if (l.isFunctionType(u)) {
					const E = u.t;
					if ("retType" in E) {
						const L = l.functionPointerType(E.retType, E.signature);
						return l.val(L, l.makeFunctionPointerValue(u, u.v.name, u.v.defineType, E.signature, E.retType));
					} else l.raiseException(l.makeTypeString(E) + " is an operator function");
				} else l.raiseException(l.makeValueString(u) + " is not a function");
				else l.raiseException("you cannot cast bitwise and on function");
			} }
		} }, $.pointer_normal = { handlers: {
			"o(*)": { default(l, u, f) {
				if (f === void 0) if (!l.isNormalPointerType(u)) l.raiseException(`pointer (${l.makeValueString(u)}) is not a normal pointer`);
				else return u.v.target === null && l.raiseException("you cannot dereference an unitialized pointer"), u.v.target;
				else l.raiseException("you cannot multiply a pointer");
			} },
			"o(->)": { default(l, u) {
				if (!l.isNormalPointerType(u)) l.raiseException(`pointer (${l.makeValueString(u)}) is not a normal pointer`);
				else return u.v.target;
			} }
		} }, $.pointer_array = { handlers: {
			"o(*)": { default(l, u, f) {
				if (f === void 0) if (!l.isArrayType(u)) l.raiseException(`pointer (${l.makeValueString(u)}) is not a normal pointer`);
				else {
					const E = u.v.target;
					u.v.position >= E.length ? l.raiseException("index out of bound " + u.v.position + " >= " + E.length) : u.v.position < 0 && l.raiseException("negative index " + u.v.position);
					const L = E[u.v.position];
					return L.array = E, L.arrayIndex = u.v.position, L;
				}
				else l.raiseException("you cannot multiply a pointer");
			} },
			"o([])": { default(l, u, f) {
				return f = l.types.pointer_array.handlers["o(+)"].default(l, u, f), l.types.pointer_array.handlers["o(*)"].default(l, f);
			} },
			"o(->)": { default(l, u) {
				return u = l.types.pointer_array.handlers["o(*)"].default(l, u), u;
			} },
			"o(-)": { default(l, u, f) {
				if (l.isArrayType(u)) if (l.isNumericType(f)) {
					const E = l.cast(l.intTypeLiteral, f).v;
					return l.val(u.t, l.makeArrayPointerValue(u.v.target, u.v.position - E));
				} else if (l.isArrayType(f)) {
					if (u.v.target === f.v.target) return u.v.position - f.v.position;
					l.raiseException("you cannot perform minus on pointers pointing to different arrays");
				} else l.raiseException(l.makeTypeString(f.t) + " is not an array pointer type");
				else l.raiseException(l.makeTypeString(u.t) + " is not an array pointer type");
			} },
			"o(<)": { default(l, u, f) {
				if (l.isArrayType(u) && l.isArrayType(f)) {
					if (u.v.target === f.v.target) return u.v.position < f.v.position;
					l.raiseException("you cannot perform compare on pointers pointing to different arrays");
				} else l.raiseException(l.makeTypeString(f.t) + " is not an array pointer type");
			} },
			"o(>)": { default(l, u, f) {
				if (l.isArrayType(u) && l.isArrayType(f)) {
					if (u.v.target === f.v.target) return u.v.position > f.v.position;
					l.raiseException("you cannot perform compare on pointers pointing to different arrays");
				} else l.raiseException(l.makeTypeString(f.t) + " is not an array pointer type");
			} },
			"o(<=)": { default(l, u, f) {
				if (l.isArrayType(u) && l.isArrayType(f)) {
					if (u.v.target === f.v.target) return u.v.position <= f.v.position;
					l.raiseException("you cannot perform compare on pointers pointing to different arrays");
				} else l.raiseException(l.makeTypeString(f.t) + " is not an array pointer type");
			} },
			"o(>=)": { default(l, u, f) {
				if (l.isArrayType(u) && l.isArrayType(f)) {
					if (u.v.target === f.v.target) return u.v.position >= f.v.position;
					l.raiseException("you cannot perform compare on pointers pointing to different arrays");
				} else l.raiseException(l.makeTypeString(f.t) + " is not an array pointer type");
			} },
			"o(+)": { default(l, u, f) {
				if (l.isArrayType(u) && l.isNumericType(f)) {
					const E = l.cast(l.intTypeLiteral, f).v;
					return l.val(u.t, l.makeArrayPointerValue(u.v.target, u.v.position + E));
				} else l.raiseException("cannot add non-numeric to an array pointer");
			} },
			"o(+=)": { default(l, u, f) {
				return f = l.types.pointer_array.handlers["o(+)"].default(l, u, f), l.types.pointer.handlers["="].default(l, u, f);
			} },
			"o(-=)": { default(l, u, f) {
				return f = l.types.pointer_array.handlers["o(-)"].default(l, u, f), l.types.pointer.handlers["="].default(l, u, f);
			} },
			"o(++)": { default(l, u, f) {
				if (u.left || l.raiseException(l.makeValString(u) + " is not a left value"), !l.isArrayType(u)) l.raiseException(l.makeTypeString(u.t) + " is not an array pointer type");
				else return f ? l.val(u.t, l.makeArrayPointerValue(u.v.target, u.v.position++)) : (u.v.position++, u);
			} },
			"o(--)": { default(l, u, f) {
				if (u.left || l.raiseException(l.makeValString(u) + " is not a left value"), !l.isArrayType(u)) l.raiseException(l.makeTypeString(u.t) + " is not an array pointer type");
				else return f ? l.val(u.t, l.makeArrayPointerValue(u.v.target, u.v.position--)) : (u.v.position--, u);
			} }
		} };
	})), require_rt = __commonJSMin(((e) => {
		Object.defineProperty(e, "__esModule", { value: !0 }), e.CRuntime = e.mergeConfig = void 0;
		const r = require_defaults();
		function p(n, $) {
			for (const F in $) $.hasOwnProperty(F) && (F in n && typeof $[F] == "object" ? p(n[F], $[F]) : n[F] = $[F]);
		}
		e.mergeConfig = p;
		var i = class {
			constructor(n) {
				this.makeOperatorFuncName = ($) => `o(${$})`, this.config = r.getDefaultConfig(), p(this.config, n), this.numericTypeOrder = r.numericTypeOrder, this.types = r.getDefaultTypes(), this.intTypeLiteral = this.primitiveType("int"), this.unsignedintTypeLiteral = this.primitiveType("unsigned int"), this.longTypeLiteral = this.primitiveType("long"), this.floatTypeLiteral = this.primitiveType("float"), this.doubleTypeLiteral = this.primitiveType("double"), this.charTypeLiteral = this.primitiveType("char"), this.unsignedcharTypeLiteral = this.primitiveType("unsigned char"), this.boolTypeLiteral = this.primitiveType("bool"), this.voidTypeLiteral = this.primitiveType("void"), this.nullPointerValue = this.makeNormalPointerValue(null), this.voidPointerType = this.normalPointerType(this.voidTypeLiteral), this.nullPointer = this.val(this.voidPointerType, this.nullPointerValue), this.scope = [{
					$name: "global",
					variables: {}
				}], this.typedefs = {};
			}
			include(n) {
				const { includes: $ } = this.config;
				if (n in $) {
					const F = $[n];
					if (this.config.loadedLibraries.includes(n)) return;
					this.config.loadedLibraries.push(n), F.load(this);
				} else this.raiseException("cannot find library: " + n);
			}
			getSize(n) {
				let $ = 0;
				if (this.isArrayType(n) && n.v.position === 0) {
					let F = 0;
					for (; F < n.v.target.length;) $ += this.getSize(n.v.target[F]), F++;
				} else $ += this.getSizeByType(n.t);
				return $;
			}
			getSizeByType(n) {
				if (this.isPointerType(n)) return this.config.limits.pointer.bytes;
				if (this.isPrimitiveType(n)) return this.config.limits[n.name].bytes;
				this.raiseException("not implemented");
			}
			getMember(n, $) {
				const F = n.t;
				if (this.isClassType(n)) {
					const l = this.getTypeSignature(F);
					if (this.types.hasOwnProperty(l)) {
						if (this.types[l].handlers.hasOwnProperty($)) return {
							t: { type: "function" },
							v: {
								defineType: F,
								name: $,
								bindThis: n
							}
						};
						{
							const u = n.v;
							if (u.members.hasOwnProperty($)) return u.members[$];
						}
					} else this.raiseException("type " + this.makeTypeString(F) + " is unknown");
				} else this.raiseException("only a class can have members");
			}
			defFunc(n, $, F, l, u, f, E, L) {
				if (f != null) {
					const h = function* (y, T, ...m) {
						y.enterScope("function " + $), u.forEach(function(M, W) {
							y.defVar(M, l[W], m[W]);
						});
						for (let M = 0, W = L.length; M < W; M++) {
							const Q = L[M];
							if (m[u.length + M] != null) y.defVar(Q.name, Q.type, m[u.length + M]);
							else {
								const Z = yield* E.visit(E, Q.expression);
								y.defVar(Q.name, Q.type, y.cast(Q.type, Z));
							}
						}
						let O = yield* E.run(f, E.source, { scope: "function" });
						return y.isTypeEqualTo(F, y.voidTypeLiteral) ? (Array.isArray(O) && O[0] === "return" && O[1] && y.raiseException("you cannot return a value from a void function"), O = void 0) : O instanceof Array && O[0] === "return" ? O = y.cast(F, O[1]) : y.raiseException("you must return a value"), y.exitScope("function " + $), O;
					};
					this.regFunc(h, n, $, l, F, L);
				} else this.regFuncPrototype(n, $, l, F, L);
			}
			makeParametersSignature(n) {
				const $ = new Array(n.length);
				let F = 0;
				for (; F < n.length;) {
					const l = n[F];
					$[F] = this.getTypeSignature(l), F++;
				}
				return $.join(",");
			}
			getCompatibleFunc(n, $, F) {
				let l;
				const u = this.getTypeSignature(n);
				if (u in this.types) {
					const f = this.types[u].handlers;
					if ($ in f) {
						const E = F.map((h) => h.t), L = this.makeParametersSignature(E);
						if (L in f[$].functions) l = f[$].functions[L];
						else {
							const h = [], y = f[$].reg;
							if (Object.keys(y).forEach((T) => {
								let m;
								const O = y[T], M = O.args;
								let W;
								const { optionalArgs: Q } = O;
								if (M[M.length - 1] === "?" && M.length - 1 <= E.length ? (m = E.slice(0, M.length - 1), W = M.slice(0, -1)) : (m = E, W = M), W.length <= m.length) {
									let Z = !0, k = 0;
									for (; Z && k < W.length;) Z = this.castable(m[k], W[k]), k++;
									for (; Z && k < m.length;) Z = this.castable(m[k], Q[k - W.length].type), k++;
									Z && h.push(f[$].functions[this.makeParametersSignature(O.args)]);
								}
							}), h.length === 0) if ("#default" in f[$]) l = f[$].functions["#default"];
							else {
								const T = E.map((m) => this.makeTypeString(m)).join(",");
								this.raiseException("no method " + $ + " in " + this.makeTypeString(n) + " accepts " + T);
							}
							else h.length > 1 ? this.raiseException("ambiguous method invoking, " + h.length + " compatible methods") : l = h[0];
						}
					} else this.raiseException("method " + $ + " is not defined in " + this.makeTypeString(n));
				} else this.raiseException("type " + this.makeTypeString(n) + " is unknown");
				return l == null && this.raiseException("method " + $ + " does not seem to be implemented"), l;
			}
			matchVarArg(n, $) {
				for (let F in n) if (F[F.length - 1] === "?" && (F = F.slice(0, -1), $.startsWith(F))) return n.functions[F];
				return null;
			}
			getFunc(n, $, F) {
				if (n !== "global" && (this.isPointerType(n) || this.isFunctionType(n))) {
					let u;
					this.isArrayType(n) ? u = "pointer_array" : this.isFunctionType(n) ? u = "function" : u = "pointer_normal";
					let f = null;
					if ($ in this.types[u].handlers ? f = this.types[u].handlers : $ in this.types.pointer.handlers && (f = this.types.pointer.handlers), f) {
						const E = this.makeParametersSignature(F);
						let L;
						if (f[$].functions != null && E in f[$].functions) return f[$].functions[E];
						if ((L = this.matchVarArg(f[$], E)) !== null) return L;
						if (f[$].default) return f[$].default;
						this.raiseException("no method " + $ + " in " + this.makeTypeString(n) + " accepts (" + E + ")");
					}
				}
				const l = this.getTypeSignature(n);
				if (l in this.types) {
					const u = this.types[l].handlers;
					if ($ in u) {
						const f = this.makeParametersSignature(F);
						let E;
						if (u[$].functions != null && f in u[$].functions) return u[$].functions[f];
						if ((E = this.matchVarArg(u[$], f)) !== null) return E;
						if (u[$].default) return u[$].default;
						this.raiseException("no method " + $ + " in " + this.makeTypeString(n) + " accepts (" + f + ")");
					} else this.raiseException("method " + $ + " is not defined in " + this.makeTypeString(n));
				} else n !== "global" && this.isPointerType(n) ? this.raiseException("this pointer has no proper method overload") : this.raiseException("type " + this.makeTypeString(n) + " is not defined");
			}
			regOperator(n, $, F, l, u) {
				return this.regFunc(n, $, this.makeOperatorFuncName(F), l, u);
			}
			regFuncPrototype(n, $, F, l, u) {
				const f = this.getTypeSignature(n);
				if (f in this.types) {
					const E = this.types[f].handlers;
					$ in E || (E[$] = {
						functions: {},
						reg: {}
					}), "reg" in E[$] || (E[$].reg = {});
					const L = this.makeParametersSignature(F);
					L in E[$] && this.raiseException("method " + $ + " with parameters (" + L + ") is already defined");
					const h = this.functionType(l, F);
					n === "global" && this.defVar($, h, this.val(h, this.makeFunctionPointerValue(null, $, n, F, l))), E[$].functions[L] = null, E[$].reg[L] == null && (E[$].reg[L] = {
						args: F,
						optionalArgs: u
					});
				} else this.raiseException("type " + this.makeTypeString(n) + " is unknown");
			}
			regFunc(n, $, F, l, u, f) {
				const E = this.getTypeSignature($);
				if (E in this.types) {
					f || (f = []);
					const L = this.types[E].handlers;
					F in L || (L[F] = {
						functions: {},
						reg: {}
					}), L[F].functions == null && (L[F].functions = {}), L[F].reg == null && (L[F].reg = {});
					const h = this.makeParametersSignature(l);
					L[F].functions[h] != null && L[F].reg[h] != null && this.raiseException("method " + F + " with parameters (" + h + ") is already defined");
					const y = this.functionType(u, l);
					if ($ === "global") if (this.varAlreadyDefined(F)) {
						const T = this.scope[0].variables[F];
						if (this.isFunctionType(T)) {
							const m = T.v;
							m.target !== null ? this.raiseException("global method " + F + " with parameters (" + h + ") is already defined") : m.target = n;
						} else this.raiseException(F + " is already defined as " + this.makeTypeString(T.t));
					} else this.defVar(F, y, this.val(y, this.makeFunctionPointerValue({
						t: {
							type: "function",
							retType: u,
							signature: l
						},
						v: {
							bindThis: null,
							defineType: $,
							name: F,
							target: n
						}
					}, F, $, l, u)));
					L[F].functions[h] = n, L[F].reg[h] = {
						args: l,
						optionalArgs: f
					};
				} else this.raiseException("type " + this.makeTypeString($) + " is unknown");
			}
			registerTypedef(n, $) {
				return this.typedefs[$] = n;
			}
			promoteNumeric(n, $) {
				if (this.isNumericType(n) && this.isNumericType($)) {
					if (this.isTypeEqualTo(n, $)) return this.isTypeEqualTo(n, this.boolTypeLiteral) ? this.intTypeLiteral : this.isTypeEqualTo(n, this.charTypeLiteral) ? this.intTypeLiteral : this.isTypeEqualTo(n, this.unsignedcharTypeLiteral) ? this.unsignedintTypeLiteral : n;
					if (this.isIntegerType(n) && this.isIntegerType($)) {
						let F;
						const l = this.getSignedType(n), u = this.getSignedType($);
						return this.isTypeEqualTo(l, u) ? F = l : this.numericTypeOrder.indexOf(l.name) <= this.numericTypeOrder.indexOf(u.name) ? this.isUnsignedType(n) && this.isUnsignedType($) ? F = $ : F = u : this.isUnsignedType(n) && this.isUnsignedType($) ? F = n : F = l, F;
					} else {
						if (!this.isIntegerType(n) && this.isIntegerType($)) return n;
						if (this.isIntegerType(n) && !this.isIntegerType($)) return $;
						if (!this.isIntegerType(n) && !this.isIntegerType($)) return this.primitiveType("double");
					}
				} else this.raiseException("you cannot promote (to) a non numeric type");
			}
			readVar(n) {
				let $ = this.scope.length - 1;
				for (; $ >= 0;) {
					const F = this.scope[$];
					if (F.variables[n] != null) return F.variables[n];
					$--;
				}
				this.raiseException("variable " + n + " does not exist");
			}
			varAlreadyDefined(n) {
				return n in this.scope[this.scope.length - 1];
			}
			defVar(n, $, F) {
				this.varAlreadyDefined(n) && this.raiseException("variable " + n + " already defined");
				const l = this.scope[this.scope.length - 1];
				F = this.clone(this.cast($, F), !0), F === void 0 ? (l.variables[n] = this.defaultValue($), l.variables[n].left = !0) : (l.variables[n] = F, l.variables[n].left = !0);
			}
			booleanToNumber(n) {
				return typeof n == "boolean" ? n ? 1 : 0 : n;
			}
			inrange(n, $, F) {
				if (this.isPrimitiveType(n)) {
					$ = this.booleanToNumber($);
					const l = this.config.limits[n.name], u = !($ <= l.max && $ >= l.min);
					if (F && u) {
						if (this.isUnsignedType(n)) return this.config.unsigned_overflow === "error" ? (this.raiseException(F), !1) : (this.config.unsigned_overflow === "warn" && console.error(F), !0);
						this.raiseException(F);
					}
					return !u;
				} else return !0;
			}
			ensureUnsigned(n, $) {
				if ($ = this.booleanToNumber($), this.isUnsignedType(n)) {
					const F = this.config.limits[n.name], l = F.max - F.min;
					$ < F.min && ($ += l * Math.ceil((F.min - $) / l)), $ > F.max && ($ = ($ - F.min) % l + F.min);
				}
				return $;
			}
			isNumericType(n) {
				return typeof n == "string" ? this.isFloatType(n) || this.isIntegerType(n) : "t" in n ? n.t !== "dummy" && this.isNumericType(n.t) : this.isFloatType(n) || this.isIntegerType(n);
			}
			isUnsignedType(n) {
				if (typeof n == "string") switch (n) {
					case "unsigned char":
					case "unsigned short":
					case "unsigned short int":
					case "unsigned":
					case "unsigned int":
					case "unsigned long":
					case "unsigned long int":
					case "unsigned long long":
					case "unsigned long long int": return !0;
					default: return !1;
				}
				else return n.type === "primitive" && this.isUnsignedType(n.name);
			}
			isIntegerType(n) {
				return typeof n == "string" ? this.config.charTypes.includes(n) || this.config.intTypes.includes(n) : "t" in n ? this.isIntegerType(n.t) : n.type === "primitive" && this.isIntegerType(n.name);
			}
			isFloatType(n) {
				if (typeof n == "string") switch (n) {
					case "float":
					case "double": return !0;
					default: return !1;
				}
				else return "t" in n ? this.isFloatType(n.t) : n.type === "primitive" && this.isFloatType(n.name);
			}
			getSignedType(n) {
				if (n.type === "primitive") return this.primitiveType(n.name.replace("unsigned", "").trim());
				this.raiseException("Cannot get signed type from non-primitive type " + this.makeTypeString(n));
			}
			castable(n, $) {
				if (n === "dummy" || $ === "dummy") {
					this.raiseException("Unexpected dummy");
					return;
				}
				return this.isTypeEqualTo(n, $) ? !0 : this.isPrimitiveType(n) && this.isPrimitiveType($) ? this.isNumericType($) && this.isNumericType(n) : this.isPointerType(n) && this.isPointerType($) ? this.isFunctionType(n) ? this.isPointerType($) : !this.isFunctionType($) : ((this.isClassType(n) || this.isClassType($)) && this.raiseException("not implemented"), !1);
			}
			cast(n, $) {
				let F;
				if ($.t === "dummy") {
					this.raiseException(this.makeValString($) + " is dummy");
					return;
				}
				if (this.isTypeEqualTo($.t, n)) return $;
				if (this.isPrimitiveType(n) && this.isPrimitiveType($.t)) {
					if (n.name === "bool") return this.val(n, $.v ? 1 : 0);
					if (["float", "double"].includes(n.name)) {
						if (!this.isNumericType($)) this.raiseException("cannot cast " + this.makeTypeString($.t) + " to " + this.makeTypeString(n));
						else if (this.inrange(n, $.v, "overflow when casting " + this.makeTypeString($.t) + " to " + this.makeTypeString(n))) return $.v = this.ensureUnsigned(n, $.v), this.val(n, $.v);
					} else {
						if (n.name.slice(0, 8) === "unsigned") {
							if (!this.isNumericType($)) this.raiseException("cannot cast " + this.makeTypeString($.t) + " to " + this.makeTypeString(n));
							else if ($.v < 0) {
								const { bytes: l } = this.config.limits[n.name];
								let u = this.booleanToNumber($.v) & (1 << 8 * l) - 1;
								if (this.inrange(n, u, `cannot cast negative value ${u} to ` + this.makeTypeString(n))) return u = this.ensureUnsigned(n, u), this.val(n, u);
							}
						}
						if (!this.isNumericType($)) this.raiseException("cannot cast " + this.makeTypeString($.t) + " to " + this.makeTypeString(n));
						else if (this.isFloatType($)) {
							if (F = $.v > 0 ? Math.floor(this.booleanToNumber($.v)) : Math.ceil(this.booleanToNumber($.v)), this.inrange(n, F, "overflow when casting " + this.makeValString($) + " to " + this.makeTypeString(n))) return F = this.ensureUnsigned(n, F), this.val(n, F);
						} else if (this.inrange(n, $.v, "overflow when casting " + this.makeValString($) + " to " + this.makeTypeString(n))) return $.v = this.ensureUnsigned(n, $.v), this.val(n, $.v);
					}
				} else if (this.isPointerType(n)) if (this.isArrayType($)) if (this.isNormalPointerType(n)) {
					if (this.isTypeEqualTo(n.targetType, $.t.eleType)) return $;
					this.raiseException(this.makeTypeString(n.targetType) + " is not equal to array element type " + this.makeTypeString($.t.eleType));
				} else if (this.isArrayType(n)) {
					if (this.isTypeEqualTo(n.eleType, $.t.eleType)) return $;
					this.raiseException("array element type " + this.makeTypeString(n.eleType) + " is not equal to array element type " + this.makeTypeString($.t.eleType));
				} else this.raiseException("cannot cast a function to a regular pointer");
				else if (this.isNormalPointerType(n)) if (this.isNormalPointerType($)) {
					if (this.isTypeEqualTo(n.targetType, $.t.targetType)) return $;
					this.raiseException(this.makeTypeString(n.targetType) + " is not equal to " + this.makeTypeString($.t.targetType));
				} else this.raiseException(this.makeTypeString($.t) + " is not a normal porinter");
				else if (this.isArrayType(n)) if (this.isNormalPointerType($)) {
					if (this.isTypeEqualTo(n.eleType, $.t.targetType)) return $;
					this.raiseException("array element type " + this.makeTypeString(n.eleType) + " is not equal to " + this.makeTypeString($.t.targetType));
				} else this.raiseException(this.makeTypeString($.t) + " is not a normal porinter");
				else this.raiseException("cannot cast a function to a regular pointer");
				else if (this.isFunctionType(n)) {
					if (this.isFunctionType($.t)) return this.val($.t, $.v);
					this.raiseException("cannot cast a regular pointer to a function");
				} else if (this.isClassType(n)) this.raiseException("not implemented");
				else {
					if (this.isClassType($.t)) return $ = this.getCompatibleFunc($.t, this.makeOperatorFuncName(n.name), [])(this, $), $;
					this.raiseException("cast failed from type " + this.makeTypeString(n) + " to " + this.makeTypeString($.t));
				}
			}
			clone(n, $) {
				return this.val(n.t, n.v, !1, $);
			}
			enterScope(n) {
				this.scope.push({
					$name: n,
					variables: {}
				});
			}
			exitScope(n) {
				for (;;) {
					const $ = this.scope.pop();
					if (!n || !(this.scope.length > 1) || $.$name === n) break;
				}
			}
			val(n, $, F = !1, l = !1) {
				if (this.isNumericType(n)) {
					let u;
					l && (typeof $ != "number" || isNaN($)) ? u = !1 : u = !0, u && (this.inrange(n, $, `overflow of ${this.makeValString({
						t: n,
						v: $
					})}`), $ = this.ensureUnsigned(n, $));
				}
				return F === void 0 && (F = !1), {
					t: n,
					v: $,
					left: F
				};
			}
			isTypeEqualTo(n, $) {
				if (n === "?" || $ === "?") return n === $;
				if (n.type === $.type) switch (n.type) {
					case "primitive": return n.name === $.name;
					case "class": return n.name === $.name;
					case "pointer":
						if ($ = $, n.ptrType === $.ptrType || n.ptrType !== "function" && $.ptrType !== "function") switch (n.ptrType) {
							case "array": return this.isTypeEqualTo(n.eleType, $.eleType || $.targetType);
							case "function": return this.isTypeEqualTo(n.targetType, $.targetType);
							case "normal": return this.isTypeEqualTo(n.targetType, $.eleType || $.targetType);
						}
						break;
					case "function":
						if (this.isTypeEqualTo(n.retType, $.retType) && n.signature.length === $.signature.length) return n.signature.every((F, l, u) => this.isTypeEqualTo(F, $.signature[l]));
						break;
				}
				return n === $;
			}
			isBoolType(n) {
				return typeof n == "string" ? n === "bool" : n.type === "primitive" && this.isBoolType(n.name);
			}
			isVoidType(n) {
				return typeof n == "string" ? n === "void" : n.type === "primitive" && this.isVoidType(n.name);
			}
			isPrimitiveType(n) {
				return typeof n == "string" ? this.isNumericType(n) || this.isBoolType(n) || this.isVoidType(n) : "t" in n ? n.t !== "dummy" && this.isPrimitiveType(n.t) : this.isNumericType(n) || this.isBoolType(n) || this.isVoidType(n);
			}
			isArrayType(n) {
				return "t" in n ? n.t !== "dummy" && this.isArrayType(n.t) : this.isPointerType(n) && n.ptrType === "array";
			}
			isArrayElementType(n) {
				return n.t !== "dummy" && "array" in n.t;
			}
			isFunctionPointerType(n) {
				return "t" in n ? n.t !== "dummy" && this.isFunctionPointerType(n.t) : this.isPointerType(n) && n.ptrType === "function";
			}
			isFunctionType(n) {
				return "t" in n ? n.t !== "dummy" && this.isFunctionType(n.t) : n.type === "function";
			}
			isNormalPointerType(n) {
				return "t" in n ? n.t !== "dummy" && this.isNormalPointerType(n.t) : this.isPointerType(n) && n.ptrType === "normal";
			}
			isPointerType(n) {
				return "t" in n ? n.t !== "dummy" && this.isPointerType(n.t) : n.type === "pointer";
			}
			isClassType(n) {
				return "t" in n ? n.t !== "dummy" && this.isClassType(n.t) : n.type === "class";
			}
			arrayPointerType(n, $) {
				return {
					type: "pointer",
					ptrType: "array",
					eleType: n,
					size: $
				};
			}
			makeArrayPointerValue(n, $) {
				return {
					target: n,
					position: $
				};
			}
			functionPointerType(n, $) {
				return {
					type: "pointer",
					ptrType: "function",
					targetType: this.functionType(n, $)
				};
			}
			functionType(n, $) {
				return {
					type: "function",
					retType: n,
					signature: $
				};
			}
			makeFunctionPointerValue(n, $, F, l, u) {
				return {
					target: n,
					name: $,
					defineType: F,
					args: l,
					retType: u
				};
			}
			normalPointerType(n) {
				return n.type === "function" ? {
					type: "pointer",
					ptrType: "function",
					targetType: n
				} : {
					type: "pointer",
					ptrType: "normal",
					targetType: n
				};
			}
			makeNormalPointerValue(n) {
				return { target: n };
			}
			simpleType(n) {
				if (Array.isArray(n)) if (n.length > 1) {
					const $ = n.filter((F) => !this.config.specifiers.includes(F)).join(" ");
					return this.simpleType($);
				} else return this.typedefs[n[0]] || this.simpleType(n[0]);
				else {
					if (this.isPrimitiveType(n)) return this.primitiveType(n);
					{
						const $ = {
							type: "class",
							name: n
						};
						if (this.getTypeSignature($) in this.types) return $;
						this.raiseException("type " + n + " is not defined");
					}
				}
			}
			newClass(n, $) {
				const F = {
					type: "class",
					name: n
				}, l = this.getTypeSignature(F);
				return l in this.types && this.raiseException(this.makeTypeString(F) + " is already defined"), this.types[l] = {
					cConstructor(u, f) {
						const E = f.v;
						E.members = {};
						let L = 0;
						for (; L < $.length;) {
							const h = $[L];
							E.members[h.name] = h.initialize != null ? h.initialize(u, f) : u.defaultValue(h.type, !0), L++;
						}
					},
					members: $,
					handlers: {}
				}, F;
			}
			primitiveType(n) {
				return {
					type: "primitive",
					name: n
				};
			}
			isCharType(n) {
				return "name" in n && this.config.charTypes.indexOf(n.name) !== -1;
			}
			isStringType(n) {
				return "t" in n ? this.isStringType(n.t) : this.isArrayType(n) && this.isCharType(n.eleType);
			}
			getStringFromCharArray(n) {
				if (this.isStringType(n.t)) {
					const { target: $ } = n.v;
					let F = "", l = 0;
					for (; l < $.length;) {
						const u = $[l];
						if (u.v === 0) break;
						F += String.fromCharCode(u.v), l++;
					}
					return F;
				} else this.raiseException("target is not a string");
			}
			makeCharArrayFromString(n, $) {
				$ || ($ = "char");
				const F = this.primitiveType($), l = this.arrayPointerType(F, n.length + 1), u = this.val(F, 0);
				return {
					t: l,
					v: {
						target: n.split("").map((f) => this.val(F, f.charCodeAt(0))).concat([u]),
						position: 0
					}
				};
			}
			getTypeSignature(n) {
				if (typeof n == "string") return n;
				let $;
				return n.type === "primitive" ? $ = "(" + n.name + ")" : n.type === "class" ? $ = "[" + n.name + "]" : n.type === "pointer" ? ($ = "{", n.ptrType === "normal" ? $ += "!" + this.getTypeSignature(n.targetType) : n.ptrType === "array" && ($ += "!" + this.getTypeSignature(n.eleType)), $ += "}") : n.type === "function" && ($ = "#" + this.getTypeSignature(n.retType) + "!" + n.signature.map((F) => this.getTypeSignature(F)).join(",")), $;
			}
			makeTypeString(n) {
				let $;
				return typeof n == "string" ? $ = "$" + n : n.type === "primitive" || n.type === "class" ? $ = n.name : n.type === "pointer" && ($ = "", n.ptrType === "normal" ? $ += this.makeTypeString(n.targetType) + "*" : n.ptrType === "array" ? $ += this.makeTypeString(n.eleType) + `[${n.size}]` : n.ptrType === "function" && ($ += this.makeTypeString(n.targetType.retType) + "(*f)(" + n.targetType.signature.map((F) => this.makeTypeString(F)).join(",") + ")")), $;
			}
			makeValueString(n, $) {
				let F;
				if ($ || ($ = {}), this.isPrimitiveType(n)) this.isTypeEqualTo(n.t, this.charTypeLiteral) ? F = "'" + String.fromCharCode(n.v) + "'" : this.isBoolType(n.t) ? F = n.v !== 0 ? "true" : "false" : F = n.v.toString();
				else if (this.isPointerType(n)) if (this.isFunctionType(n.t)) F = "<function>";
				else if (this.isArrayType(n)) if (this.isTypeEqualTo(n.t.eleType, this.charTypeLiteral)) F = "\"" + this.getStringFromCharArray(n) + "\"";
				else if ($.noArray) F = "[...]";
				else {
					$.noArray = !0;
					const l = [];
					for (let u = n.v.position, f = n.v.target.length, E = n.v.position <= f; E ? u < f : u > f; E ? u++ : u--) l.push(this.makeValueString(n.v.target[u], $));
					F = "[" + l.join(",") + "]";
				}
				else this.isNormalPointerType(n) ? $.noPointer ? F = "->?" : ($.noPointer = !0, F = "->" + this.makeValueString(n.v.target)) : this.raiseException("unknown pointer type");
				else this.isClassType(n) && (F = "<object>");
				return F;
			}
			makeValString(n) {
				return this.makeValueString(n) + "(" + this.makeTypeString(n.t) + ")";
			}
			defaultValue(n, $ = !1) {
				if (n.type === "primitive") return this.val(n, NaN, $, !0);
				if (n.type === "class") {
					const F = this.val(n, { members: {} }, $);
					return this.types[this.getTypeSignature(n)].cConstructor(this, F), F;
				} else if (n.type === "pointer") {
					if (n.ptrType === "normal") return this.val(n, this.makeNormalPointerValue(null), $);
					if (n.ptrType === "array") {
						const F = [];
						for (let l = 0, u = n.size, f = 0 <= u; f ? l < u : l > u; f ? l++ : l--) F[l] = this.defaultValue(n.eleType, !0);
						return this.val(n, this.makeArrayPointerValue(F, 0), $);
					} else if (n.ptrType === "function") return this.val(this.functionPointerType(n.targetType.retType, n.targetType.signature), this.makeFunctionPointerValue(null, null, null, n.targetType.signature, n.targetType.retType));
				}
			}
			raiseException(n, $) {
				if (this.interp) {
					$ == null && ({currentNode: $} = this.interp);
					const F = (() => {
						if ($ != null) {
							const l = $.sLine, u = $.sColumn;
							return l + ":" + u;
						} else return "<position unavailable>";
					})();
					throw new Error(F + " " + n);
				} else throw new Error(n);
			}
		};
		e.CRuntime = i;
	})), require_interpreter = __commonJSMin(((e) => {
		Object.defineProperty(e, "__esModule", { value: !0 }), e.Interpreter = e.BaseInterpreter = void 0;
		const r = function* () {
			return yield null;
		}, p = r(), i = (u) => u?.constructor === p.constructor, n = (u) => u?.constructor === r.constructor;
		var $ = class {
			constructor(u) {
				this.rt = u;
			}
		};
		e.BaseInterpreter = $;
		function F(u) {
			return u == null ? !1 : typeof u[Symbol.iterator] == "function";
		}
		var l = class extends $ {
			constructor(u) {
				super(u), this.visitors = {
					*TranslationUnit(f, E, L) {
						({rt: u} = f);
						let h = 0;
						for (; h < E.ExternalDeclarations.length;) {
							const y = E.ExternalDeclarations[h];
							yield* f.visit(f, y), h++;
						}
					},
					*DirectDeclarator(f, E, L) {
						({rt: u} = f);
						let { basetype: h } = L;
						if (h = f.buildRecursivePointerType(E.Pointer, h, 0), E.right.length === 1) {
							let y;
							const T = E.right[0];
							let m = null;
							if (T.type === "DirectDeclarator_modifier_ParameterTypeList" ? (m = T.ParameterTypeList, {varargs: y} = m) : T.type === "DirectDeclarator_modifier_IdentifierList" && T.IdentifierList === null && (m = T.ParameterTypeList), m != null) {
								const O = [];
								for (const M of m.ParameterList) {
									const W = u.simpleType(M.DeclarationSpecifiers);
									let Q;
									if (M.Declarator != null) {
										const Z = M.Declarator.Pointer;
										if (Q = f.buildRecursivePointerType(Z, W, 0), M.Declarator.right != null && M.Declarator.right.length > 0) {
											const k = [];
											for (let te = 0; te < M.Declarator.right.length; te++) {
												let ie = M.Declarator.right[te];
												ie.type !== "DirectDeclarator_modifier_array" && u.raiseException("unacceptable array initialization", ie), ie.Expression !== null ? ie = u.cast(u.intTypeLiteral, yield* f.visit(f, ie.Expression, L)).v : te > 0 ? u.raiseException("multidimensional array must have bounds for all dimensions except the first", ie) : ie = -1, k.push(ie);
											}
											Q = f.arrayType(k, Q);
										}
									} else Q = W;
									O.push(Q);
								}
								h = u.functionType(h, O);
							}
						}
						if (E.right.length > 0 && E.right[0].type === "DirectDeclarator_modifier_array") {
							const y = [];
							for (let T = 0; T < E.right.length; T++) {
								let m = E.right[T];
								m.type !== "DirectDeclarator_modifier_array" && u.raiseException("unacceptable array initialization", m), m.Expression !== null ? m = u.cast(u.intTypeLiteral, yield* f.visit(f, m.Expression, L)).v : T > 0 ? u.raiseException("multidimensional array must have bounds for all dimensions except the first", m) : m = -1, y.push(m);
							}
							h = f.arrayType(y, h);
						}
						if (E.left.type === "Identifier") return {
							type: h,
							name: E.left.Identifier
						};
						{
							const y = L.basetype;
							L.basetype = h;
							const T = yield* f.visit(f, E.left, L);
							return L.basetype = y, T;
						}
					},
					*TypedefDeclaration(f, E, L) {
						({rt: u} = f);
						const h = u.simpleType(E.DeclarationSpecifiers), y = L.basetype;
						L.basetype = h;
						for (const T of E.Declarators) {
							const { type: m, name: O } = yield* f.visit(f, T, L);
							u.registerTypedef(m, O);
						}
						L.basetype = y;
					},
					*FunctionDefinition(f, E, L) {
						({rt: u} = f);
						const { scope: h } = L, y = E.Declarator.left.Identifier;
						let T = u.simpleType(E.DeclarationSpecifiers);
						const m = E.Declarator.Pointer;
						T = f.buildRecursivePointerType(m, T, 0);
						const O = [], M = [], W = [];
						let Q, Z;
						E.Declarator.right.type === "DirectDeclarator_modifier_ParameterTypeList" ? (Q = E.Declarator.right.ParameterTypeList, {varargs: Z} = Q) : E.Declarator.right.type === "DirectDeclarator_modifier_IdentifierList" && E.Declarator.right.IdentifierList === null ? Q = { ParameterList: [] } : u.raiseException("unacceptable argument list", E.Declarator.right);
						let k = 0;
						for (; k < Q.ParameterList.length;) {
							const ie = Q.ParameterList[k];
							ie.Declarator == null && u.raiseException("missing declarator for argument", ie);
							const ue = ie.Declarator.Initializers, Se = ie.Declarator.Declarator.Pointer, Xe = u.simpleType(ie.DeclarationSpecifiers);
							let Oe = f.buildRecursivePointerType(Se, Xe, 0);
							const be = ie.Declarator.Declarator.left.Identifier;
							if (ie.Declarator.Declarator.right.length > 0) {
								const Fr = [];
								let yr = 0;
								for (; yr < ie.Declarator.Declarator.right.length;) {
									let qe = ie.Declarator.Declarator.right[yr];
									qe.type !== "DirectDeclarator_modifier_array" && u.raiseException("unacceptable array initialization", qe), qe.Expression !== null ? qe = u.cast(u.intTypeLiteral, yield* f.visit(f, qe.Expression, L)).v : yr > 0 ? u.raiseException("multidimensional array must have bounds for all dimensions except the first", qe) : qe = -1, Fr.push(qe), yr++;
								}
								Oe = f.arrayType(Fr, Oe);
							}
							ue != null ? W.push({
								type: Oe,
								name: be,
								expression: ue.Expression
							}) : (W.length > 0 && u.raiseException("all default arguments must be at the end of arguments list", ie), O.push(Oe), M.push(be)), k++;
						}
						const te = E.CompoundStatement;
						u.defFunc(h, y, T, O, M, te, f, W);
					},
					*Declaration(f, E, L) {
						({rt: u} = f);
						const h = u.simpleType(E.DeclarationSpecifiers);
						for (const y of E.InitDeclaratorList) {
							let T = y.Initializers;
							if (y.Declarator.right.length > 0 && y.Declarator.right[0].type === "DirectDeclarator_modifier_array") {
								const m = [];
								for (let Q = 0; Q < y.Declarator.right.length; Q++) {
									let Z = y.Declarator.right[Q];
									if (Z.Expression !== null) Z = u.cast(u.intTypeLiteral, yield* f.visit(f, Z.Expression, L)).v;
									else if (Q > 0) u.raiseException("multidimensional array must have bounds for all dimensions except the first", Z);
									else if (T.type === "Initializer_expr") {
										const k = yield* f.visit(f, T, L);
										u.isCharType(h) && u.isArrayType(k) && u.isCharType(k.t.eleType) ? (Z = k.v.target.length, T = {
											type: "Initializer_array",
											Initializers: k.v.target.map((te) => ({
												type: "Initializer_expr",
												shorthand: te
											}))
										}) : u.raiseException("cannot initialize an array to " + u.makeValString(k), T);
									} else Z = T.Initializers.length;
									m.push(Z);
								}
								L.node = T, T = yield* f.arrayInit(m, T, h, L), delete L.node;
								const O = L.basetype;
								L.basetype = h;
								const { name: M, type: W } = yield* f.visit(f, y.Declarator, L);
								L.basetype = O, u.defVar(M, T.t, T);
							} else {
								const m = L.basetype;
								L.basetype = h;
								const { name: O, type: M } = yield* f.visit(f, y.Declarator, L);
								L.basetype = m, T == null ? T = u.defaultValue(M, !0) : T = yield* f.visit(f, T.Expression), u.defVar(O, M, T);
							}
						}
					},
					*Initializer_expr(f, E, L) {
						return {rt: u} = f, yield* f.visit(f, E.Expression, L);
					},
					*Label_case(f, E, L) {
						({rt: u} = f);
						const h = yield* f.visit(f, E.ConstantExpression);
						if (L.switch === void 0 && u.raiseException("you cannot use case outside switch block"), L.scope === "SelectionStatement_switch_cs") return ["switch", u.cast(h.t, L.switch).v === h.v];
						u.raiseException("you can only use case directly in a switch block");
					},
					Label_default(f, E, L) {
						if ({rt: u} = f, L.switch === void 0 && u.raiseException("you cannot use default outside switch block"), L.scope === "SelectionStatement_switch_cs") return ["switch", !0];
						u.raiseException("you can only use default directly in a switch block");
					},
					*CompoundStatement(f, E, L) {
						let h;
						({rt: u} = f);
						const y = E.Statements;
						let T, m;
						const O = L.scope;
						if (L.scope === "SelectionStatement_switch") {
							L.scope = "SelectionStatement_switch_cs", u.enterScope(L.scope);
							let M = !1;
							for (m = 0; m < y.length;) {
								if (h = y[m], h.type === "Label_case" || h.type === "Label_default") T = yield* f.visit(f, h, L), T[1] && (M = !0);
								else if (M && (T = yield* f.visit(f, h, L), T instanceof Array)) return T;
								m++;
							}
							u.exitScope(L.scope), L.scope = O;
						} else {
							L.scope = "CompoundStatement", u.enterScope(L.scope);
							for (h of y) if (T = yield* f.visit(f, h, L), T instanceof Array) break;
							return u.exitScope(L.scope), L.scope = O, T;
						}
					},
					*ExpressionStatement(f, E, L) {
						({rt: u} = f), E.Expression != null && (yield* f.visit(f, E.Expression, L));
					},
					*SelectionStatement_if(f, E, L) {
						({rt: u} = f);
						const h = L.scope;
						L.scope = "SelectionStatement_if", u.enterScope(L.scope);
						const y = yield* f.visit(f, E.Expression, L);
						let T;
						return u.cast(u.boolTypeLiteral, y).v ? T = yield* f.visit(f, E.Statement, L) : E.ElseStatement && (T = yield* f.visit(f, E.ElseStatement, L)), u.exitScope(L.scope), L.scope = h, T;
					},
					*SelectionStatement_switch(f, E, L) {
						({rt: u} = f);
						const h = L.scope;
						L.scope = "SelectionStatement_switch", u.enterScope(L.scope);
						const y = yield* f.visit(f, E.Expression, L), T = L.switch;
						L.switch = y;
						const m = yield* f.visit(f, E.Statement, L);
						L.switch = T;
						let O;
						return m instanceof Array && m[0] !== "break" && (O = m), u.exitScope(L.scope), L.scope = h, O;
					},
					*IterationStatement_while(f, E, L) {
						let h;
						({rt: u} = f);
						const y = L.scope;
						for (L.scope = "IterationStatement_while", u.enterScope(L.scope);;) {
							if (E.Expression != null) {
								let m = yield* f.visit(f, E.Expression, L);
								if (m = u.cast(u.boolTypeLiteral, m).v, !m) break;
							}
							const T = yield* f.visit(f, E.Statement, L);
							if (T instanceof Array) {
								let m;
								switch (T[0]) {
									case "continue": break;
									case "break":
										m = !0;
										break;
									case "return":
										h = T, m = !0;
										break;
								}
								if (m) break;
							}
						}
						return u.exitScope(L.scope), L.scope = y, h;
					},
					*IterationStatement_do(f, E, L) {
						let h;
						({rt: u} = f);
						const y = L.scope;
						for (L.scope = "IterationStatement_do", u.enterScope(L.scope);;) {
							const T = yield* f.visit(f, E.Statement, L);
							if (T instanceof Array) {
								let m;
								switch (T[0]) {
									case "continue": break;
									case "break":
										m = !0;
										break;
									case "return":
										h = T, m = !0;
										break;
								}
								if (m) break;
							}
							if (E.Expression != null) {
								let m = yield* f.visit(f, E.Expression, L);
								if (m = u.cast(u.boolTypeLiteral, m).v, !m) break;
							}
						}
						return u.exitScope(L.scope), L.scope = y, h;
					},
					*IterationStatement_for(f, E, L) {
						let h;
						({rt: u} = f);
						const y = L.scope;
						for (L.scope = "IterationStatement_for", u.enterScope(L.scope), E.Initializer && (E.Initializer.type === "Declaration" ? yield* f.visit(f, E.Initializer, L) : yield* f.visit(f, E.Initializer, L));;) {
							if (E.Expression != null) {
								let m = yield* f.visit(f, E.Expression, L);
								if (m = u.cast(u.boolTypeLiteral, m).v, !m) break;
							}
							const T = yield* f.visit(f, E.Statement, L);
							if (T instanceof Array) {
								let m;
								switch (T[0]) {
									case "continue": break;
									case "break":
										m = !0;
										break;
									case "return":
										h = T, m = !0;
										break;
								}
								if (m) break;
							}
							E.Loop && (yield* f.visit(f, E.Loop, L));
						}
						return u.exitScope(L.scope), L.scope = y, h;
					},
					JumpStatement_goto(f, E, L) {
						({rt: u} = f), u.raiseException("not implemented");
					},
					JumpStatement_continue(f, E, L) {
						return {rt: u} = f, ["continue"];
					},
					JumpStatement_break(f, E, L) {
						return {rt: u} = f, ["break"];
					},
					*JumpStatement_return(f, E, L) {
						return {rt: u} = f, E.Expression ? ["return", yield* f.visit(f, E.Expression, L)] : ["return"];
					},
					IdentifierExpression(f, E, L) {
						return {rt: u} = f, u.readVar(E.Identifier);
					},
					*ParenthesesExpression(f, E, L) {
						return {rt: u} = f, yield* f.visit(f, E.Expression, L);
					},
					*PostfixExpression_ArrayAccess(f, E, L) {
						({rt: u} = f);
						const h = yield* f.visit(f, E.Expression, L), y = yield* f.visit(f, E.index, L), T = u.getFunc(h.t, u.makeOperatorFuncName("[]"), [y.t])(u, h, y);
						return i(T) ? yield* T : T;
					},
					*PostfixExpression_MethodInvocation(f, E, L) {
						let h;
						({rt: u} = f);
						const y = yield* f.visit(f, E.Expression, L), T = yield* (function* () {
							const O = [];
							for (const M of E.args) {
								const W = yield* f.visit(f, M, L);
								O.push(W);
							}
							return O;
						}).call(this);
						y.v.bindThis != null ? {bindThis: h} = y.v : h = y;
						const m = u.getFunc(y.t, u.makeOperatorFuncName("()"), T.map((O) => O.t))(u, y, h, ...T);
						return i(m) ? yield* m : m;
					},
					*PostfixExpression_MemberAccess(f, E, L) {
						({rt: u} = f);
						const h = yield* f.visit(f, E.Expression, L);
						return u.getMember(h, E.member);
					},
					*PostfixExpression_MemberPointerAccess(f, E, L) {
						({rt: u} = f);
						let h = yield* f.visit(f, E.Expression, L);
						if (u.isPointerType(h.t) && !u.isFunctionType(h.t)) {
							const { member: y } = E;
							return h = yield* u.getFunc(h.t, u.makeOperatorFuncName("->"), [])(u, h), u.getMember(h, y);
						} else {
							const y = yield* f.visit(f, {
								type: "IdentifierExpression",
								Identifier: E.member
							}, L);
							return h = yield* u.getFunc(h.t, u.makeOperatorFuncName("->"), [y.t])(u, h), u.getMember(h, y);
						}
					},
					*PostfixExpression_PostIncrement(f, E, L) {
						({rt: u} = f);
						const h = yield* f.visit(f, E.Expression, L), y = u.getFunc(h.t, u.makeOperatorFuncName("++"), ["dummy"])(u, h, {
							t: "dummy",
							v: null
						});
						return i(y) ? yield* y : y;
					},
					*PostfixExpression_PostDecrement(f, E, L) {
						({rt: u} = f);
						const h = yield* f.visit(f, E.Expression, L), y = u.getFunc(h.t, u.makeOperatorFuncName("--"), ["dummy"])(u, h, {
							t: "dummy",
							v: null
						});
						return i(y) ? yield* y : y;
					},
					*UnaryExpression_PreIncrement(f, E, L) {
						({rt: u} = f);
						const h = yield* f.visit(f, E.Expression, L), y = u.getFunc(h.t, u.makeOperatorFuncName("++"), [])(u, h);
						return i(y) ? yield* y : y;
					},
					*UnaryExpression_PreDecrement(f, E, L) {
						({rt: u} = f);
						const h = yield* f.visit(f, E.Expression, L), y = u.getFunc(h.t, u.makeOperatorFuncName("--"), [])(u, h);
						return i(y) ? yield* y : y;
					},
					*UnaryExpression(f, E, L) {
						({rt: u} = f);
						const h = yield* f.visit(f, E.Expression, L), y = u.getFunc(h.t, u.makeOperatorFuncName(E.op), [])(u, h);
						return i(y) ? yield* y : y;
					},
					*UnaryExpression_Sizeof_Expr(f, E, L) {
						({rt: u} = f);
						const h = yield* f.visit(f, E.Expression, L);
						return u.val(u.intTypeLiteral, u.getSize(h));
					},
					*UnaryExpression_Sizeof_Type(f, E, L) {
						({rt: u} = f);
						const h = yield* f.visit(f, E.TypeName, L);
						return u.val(u.intTypeLiteral, u.getSizeByType(h));
					},
					*CastExpression(f, E, L) {
						({rt: u} = f);
						const h = yield* f.visit(f, E.Expression, L), y = yield* f.visit(f, E.TypeName, L);
						return u.cast(y, h);
					},
					TypeName(f, E, L) {
						({rt: u} = f);
						const h = [];
						for (const y of E.base) y !== "const" && h.push(y);
						return u.simpleType(h);
					},
					*BinOpExpression(f, E, L) {
						({rt: u} = f);
						const { op: h } = E;
						if (h === "&&") return E.type = "LogicalANDExpression", yield* f.visit(f, E, L);
						if (h === "||") return E.type = "LogicalORExpression", yield* f.visit(f, E, L);
						{
							const y = yield* f.visit(f, E.left, L), T = yield* f.visit(f, E.right, L), m = u.getFunc(y.t, u.makeOperatorFuncName(h), [T.t])(u, y, T);
							return i(m) ? yield* m : m;
						}
					},
					*LogicalANDExpression(f, E, L) {
						let h;
						({rt: u} = f);
						const y = yield* f.visit(f, E.left, L);
						if ("&&" in u.types[u.getTypeSignature(y.t)]) {
							h = yield* f.visit(f, E.right, L);
							const T = u.getFunc(y.t, u.makeOperatorFuncName("&&"), [h.t])(u, y, h);
							return i(T) ? yield* T : T;
						} else return u.cast(u.boolTypeLiteral, y).v ? yield* f.visit(f, E.right, L) : y;
					},
					*LogicalORExpression(f, E, L) {
						let h;
						({rt: u} = f);
						const y = yield* f.visit(f, E.left, L);
						if ("||" in u.types[u.getTypeSignature(y.t)]) {
							h = yield* f.visit(f, E.right, L);
							const T = u.getFunc(y.t, u.makeOperatorFuncName("||"), [h.t])(u, y, h);
							return i(T) ? yield* T : T;
						} else return u.cast(u.boolTypeLiteral, y).v ? y : yield* f.visit(f, E.right, L);
					},
					*ConditionalExpression(f, E, L) {
						return {rt: u} = f, u.cast(u.boolTypeLiteral, yield* f.visit(f, E.cond, L)).v ? yield* f.visit(f, E.t, L) : yield* f.visit(f, E.f, L);
					},
					*ConstantExpression(f, E, L) {
						return {rt: u} = f, yield* f.visit(f, E.Expression, L);
					},
					*StringLiteralExpression(f, E, L) {
						return yield* f.visit(f, E.value, L);
					},
					StringLiteral(f, E, L) {
						switch ({rt: u} = f, E.prefix) {
							case null:
								let h = -1, y = 1;
								for (const O of E.value) {
									const M = O.charCodeAt(0);
									h < M && (h = M), y > M && (y = M);
								}
								const { limits: T } = u.config, m = h <= T.char.max && y >= T.char.min ? "char" : "wchar_t";
								return u.makeCharArrayFromString(E.value, m);
							case "L": return u.makeCharArrayFromString(E.value, "wchar_t");
							case "u8": return u.makeCharArrayFromString(E.value, "char");
							case "u": return u.makeCharArrayFromString(E.value, "char16_t");
							case "U": return u.makeCharArrayFromString(E.value, "char32_t");
						}
					},
					BooleanConstant(f, E, L) {
						return {rt: u} = f, u.val(u.boolTypeLiteral, E.value === "true" ? 1 : 0);
					},
					CharacterConstant(f, E, L) {
						({rt: u} = f);
						const h = E.Char;
						return h.length !== 1 && u.raiseException("a character constant must have and only have one character."), u.val(u.charTypeLiteral, h[0].charCodeAt(0));
					},
					*FloatConstant(f, E, L) {
						({rt: u} = f);
						const h = yield* f.visit(f, E.Expression, L);
						return u.val(u.floatTypeLiteral, h.v);
					},
					DecimalConstant(f, E, L) {
						return {rt: u} = f, u.val(u.unsignedintTypeLiteral, parseInt(E.value, 10));
					},
					HexConstant(f, E, L) {
						return {rt: u} = f, u.val(u.unsignedintTypeLiteral, parseInt(E.value, 16));
					},
					BinaryConstant(f, E, L) {
						return {rt: u} = f, u.val(u.unsignedintTypeLiteral, parseInt(E.value, 2));
					},
					DecimalFloatConstant(f, E, L) {
						return {rt: u} = f, u.val(u.doubleTypeLiteral, parseFloat(E.value));
					},
					HexFloatConstant(f, E, L) {
						return {rt: u} = f, u.val(u.doubleTypeLiteral, parseInt(E.value, 16));
					},
					OctalConstant(f, E, L) {
						return {rt: u} = f, u.val(u.unsignedintTypeLiteral, parseInt(E.value, 8));
					},
					NamespaceDefinition(f, E, L) {
						({rt: u} = f), u.raiseException("not implemented");
					},
					UsingDirective(f, E, L) {
						({rt: u} = f), E.Identifier;
					},
					UsingDeclaration(f, E, L) {
						({rt: u} = f), u.raiseException("not implemented");
					},
					NamespaceAliasDefinition(f, E, L) {
						({rt: u} = f), u.raiseException("not implemented");
					},
					unknown(f, E, L) {
						({rt: u} = f), u.raiseException("unhandled syntax " + E.type);
					}
				};
			}
			*visit(u, f, E) {
				let L;
				const { rt: h } = u;
				if ("type" in f) {
					E === void 0 && (E = { scope: "global" });
					const y = this.currentNode;
					if (this.currentNode = f, f.type in this.visitors) {
						const T = this.visitors[f.type];
						if (n(T)) {
							const m = T(u, f, E);
							m != null ? F(m) ? L = yield* m : L = yield m : L = yield null;
						} else yield L = T(u, f, E);
					} else L = this.visitors.unknown(u, f, E);
					this.currentNode = y;
				} else this.currentNode = f, this.rt.raiseException("untyped syntax structure");
				return L;
			}
			*run(u, f, E) {
				return this.rt.interp = this, this.source = f, yield* this.visit(this, u, E);
			}
			*arrayInit(u, f, E, L) {
				if (u.length > 0) {
					let h;
					const y = u[0];
					if (f) if (f.type === "Initializer_array" && f.Initializers != null && y >= f.Initializers.length) if (f.Initializers.length === 0) {
						const T = new Array(y);
						let m = 0;
						for (; m < y;) T[m] = {
							type: "Initializer_expr",
							shorthand: this.rt.defaultValue(E)
						}, m++;
						f.Initializers = T;
					} else if (f.Initializers.length === 1 && this.rt.isIntegerType(E)) if (h = this.rt.cast(E, yield* this.visit(this, f.Initializers[0].Expression, L)), h.v === -1 || h.v === 0) {
						const T = new Array(y);
						let m = 0;
						for (; m < y;) T[m] = {
							type: "Initializer_expr",
							shorthand: this.rt.val(E, h.v)
						}, m++;
						f.Initializers = T;
					} else {
						const T = new Array(y);
						T[0] = this.rt.val(E, -1);
						let m = 1;
						for (; m < y;) T[m] = {
							type: "Initializer_expr",
							shorthand: this.rt.defaultValue(E)
						}, m++;
						f.Initializers = T;
					}
					else {
						const T = new Array(y);
						let m = 0;
						for (; m < f.Initializers.length;) {
							const O = f.Initializers[m];
							let M;
							"shorthand" in O ? M = O : O.type === "Initializer_expr" ? M = {
								type: "Initializer_expr",
								shorthand: yield* this.visit(this, O.Expression, L)
							} : O.type === "Initializer_array" ? M = {
								type: "Initializer_expr",
								shorthand: yield* this.arrayInit(u.slice(1), O, E, L)
							} : this.rt.raiseException("Not implemented initializer type: " + O.type), T[m] = M, m++;
						}
						for (m = f.Initializers.length; m < y;) T[m] = {
							type: "Initializer_expr",
							shorthand: this.rt.defaultValue(this.arrayType(u.slice(1), E))
						}, m++;
						f.Initializers = T;
					}
					else if (f.type === "Initializer_expr") {
						let T;
						"shorthand" in f ? T = f.shorthand : T = yield* this.visit(this, f, L), this.rt.isArrayType(T) && this.rt.isTypeEqualTo(E, T.t.eleType) ? f = {
							type: "Initializer_array",
							Initializers: T.v.target.map((m) => ({
								type: "Initializer_expr",
								shorthand: m
							}))
						} : this.rt.raiseException("cannot initialize an array to " + this.rt.makeValString(T), L.node);
					} else this.rt.raiseException("dimensions do not agree, " + y + " != " + f.Initializers.length, L.node);
					{
						const T = [], m = this.rt.val(this.arrayType(u, E), this.rt.makeArrayPointerValue(T, 0), !0);
						let O = 0;
						for (; O < y;) f && O < f.Initializers.length ? T[O] = yield* this.arrayInit(u.slice(1), f.Initializers[O], E, L) : T[O] = yield* this.arrayInit(u.slice(1), null, E, L), O++;
						return m;
					}
				} else {
					f && f.type !== "Initializer_expr" && this.rt.raiseException("dimensions do not agree, too few initializers", L.node);
					let h;
					f ? "shorthand" in f ? h = f.shorthand : h = yield* this.visit(this, f.Expression, L) : h = this.rt.defaultValue(E);
					const y = this.rt.cast(this.arrayType(u, E), h);
					return y.left = !0, y;
				}
			}
			arrayType(u, f) {
				return u.length > 0 ? this.rt.arrayPointerType(this.arrayType(u.slice(1), f), u[0]) : f;
			}
			buildRecursivePointerType(u, f, E) {
				if (u && u.length > E) {
					const L = this.rt.normalPointerType(f);
					return this.buildRecursivePointerType(u, L, E + 1);
				} else return f;
			}
		};
		e.Interpreter = l;
	})), require_ast = __commonJSMin(((exports, module) => {
		module.exports = (function() {
			"use strict";
			function peg$subclass(e, r) {
				function p() {
					this.constructor = e;
				}
				p.prototype = r.prototype, e.prototype = new p();
			}
			function peg$SyntaxError(e, r, p, i) {
				this.message = e, this.expected = r, this.found = p, this.location = i, this.name = "SyntaxError", typeof Error.captureStackTrace == "function" && Error.captureStackTrace(this, peg$SyntaxError);
			}
			peg$subclass(peg$SyntaxError, Error);
			function peg$parse(input) {
				var options = arguments.length > 1 ? arguments[1] : {}, parser = this, peg$FAILED = {}, peg$startRuleFunctions = { TranslationUnit: peg$parseTranslationUnit }, peg$startRuleFunction = peg$parseTranslationUnit, peg$c0 = function(e) {
					return addPositionInfo({
						type: "TranslationUnit",
						ExternalDeclarations: e
					});
				}, peg$c1 = function(e, r) {
					return addPositionInfo({
						type: "NamespaceDefinition",
						Identifier: e,
						ExternalDeclarations: r
					});
				}, peg$c2 = function(e) {
					return addPositionInfo({
						type: "UsingDirective",
						Identifier: e
					});
				}, peg$c3 = function(e, r) {
					return addPositionInfo({
						type: "UsingDeclaration",
						scope: e,
						Identifier: r
					});
				}, peg$c4 = function(e, r) {
					return addPositionInfo({
						type: "NamespaceAliasDefinition",
						target: r,
						Identifier: e
					});
				}, peg$c5 = function(e, r) {
					return e;
				}, peg$c6 = function(e, r, p) {
					return addPositionInfo({
						type: "TypedefDeclaration",
						DeclarationSpecifiers: e,
						Declarators: [r].concat(p)
					});
				}, peg$c7 = function(e, r, p) {
					return null;
				}, peg$c8 = function(e, r, p, i) {
					return p.Pointer = r, addPositionInfo({
						type: "FunctionDefinition",
						DeclarationSpecifiers: e,
						Declarator: p,
						CompoundStatement: i
					});
				}, peg$c9 = function(e) {
					return addPositionInfo({
						type: "DeclarationList",
						Declarations: e
					});
				}, peg$c10 = function(e) {
					return addPositionInfo({
						type: "Label_case",
						ConstantExpression: e
					});
				}, peg$c11 = function() {
					return addPositionInfo({ type: "Label_default" });
				}, peg$c12 = function(e) {
					return addPositionInfo({
						type: "CompoundStatement",
						Statements: e
					});
				}, peg$c13 = function(e) {
					return addPositionInfo({
						type: "ExpressionStatement",
						Expression: e
					});
				}, peg$c14 = function(e, r, p) {
					return addPositionInfo({
						type: "SelectionStatement_if",
						Expression: e,
						Statement: r,
						ElseStatement: p ? p[1] : null
					});
				}, peg$c15 = function(e, r) {
					return addPositionInfo({
						type: "SelectionStatement_switch",
						Expression: e,
						Statement: r
					});
				}, peg$c16 = function(e, r) {
					return addPositionInfo({
						type: "IterationStatement_while",
						Expression: e,
						Statement: r
					});
				}, peg$c17 = function(e, r) {
					return addPositionInfo({
						type: "IterationStatement_do",
						Expression: r,
						Statement: e
					});
				}, peg$c18 = function(e, r, p, i) {
					return addPositionInfo({
						type: "IterationStatement_for",
						Initializer: e,
						Expression: r,
						Loop: p,
						Statement: i
					});
				}, peg$c19 = function(e) {
					return addPositionInfo({
						type: "JumpStatement_goto",
						Identifier: e
					});
				}, peg$c20 = function() {
					return addPositionInfo({ type: "JumpStatement_continue" });
				}, peg$c21 = function() {
					return addPositionInfo({ type: "JumpStatement_break" });
				}, peg$c22 = function(e) {
					return addPositionInfo({
						type: "JumpStatement_return",
						Expression: e
					});
				}, peg$c23 = function(e, r) {
					return addPositionInfo({
						type: "Declaration",
						DeclarationSpecifiers: e,
						InitDeclaratorList: r
					});
				}, peg$c24 = function(e, r, p) {
					return e.concat([r]).concat(p);
				}, peg$c25 = function(e) {
					return e;
				}, peg$c26 = function(e) {
					return e;
				}, peg$c27 = function(e) {
					return e;
				}, peg$c28 = function(e, r) {
					return r;
				}, peg$c29 = function(e, r) {
					return [e].concat(r);
				}, peg$c30 = function(e, r) {
					return addPositionInfo({
						type: "InitDeclarator",
						Declarator: e,
						Initializers: r
					});
				}, peg$c31 = function(e) {
					return e;
				}, peg$c32 = function(e) {
					return addPositionInfo({
						type: "Identifier",
						Identifier: e
					});
				}, peg$c33 = function(e) {
					return addPositionInfo({
						type: "DirectDeclarator_modifier_ParameterTypeList",
						ParameterTypeList: e
					});
				}, peg$c34 = function(e, r) {
					return addPositionInfo({
						type: "DirectDeclarator",
						left: e,
						right: r
					});
				}, peg$c35 = function(e, r) {
					return r.Pointer = e, r;
				}, peg$c36 = function(e, r) {
					return addPositionInfo({
						type: "DirectDeclarator_modifier_array",
						Modifier: e || [],
						Expression: r
					});
				}, peg$c37 = function(e, r) {
					return addPositionInfo({
						type: "DirectDeclarator_modifier_array",
						Modifier: ["static"].concat(e),
						Expression: r
					});
				}, peg$c38 = function(e) {
					return addPositionInfo({
						type: "DirectDeclarator_modifier_star_array",
						Modifier: e.concat["*"]
					});
				}, peg$c39 = function(e) {
					return addPositionInfo({
						type: "DirectDeclarator_modifier_IdentifierList",
						IdentifierList: e
					});
				}, peg$c40 = function(e, r) {
					return addPositionInfo({
						type: "ParameterTypeList",
						ParameterList: e,
						varargs: r !== null
					});
				}, peg$c41 = function(e, r) {
					return e ? [e].concat(r) : r;
				}, peg$c42 = function(e, r) {
					return addPositionInfo({
						type: "ParameterDeclaration",
						DeclarationSpecifiers: e,
						Declarator: r
					});
				}, peg$c43 = function(e, r) {
					return addPositionInfo({
						type: "TypeName",
						base: e,
						extra: r
					});
				}, peg$c44 = function(e) {
					return addPositionInfo({
						type: "AbstractDeclarator",
						Pointer: e
					});
				}, peg$c45 = function(e) {
					return addPositionInfo({
						type: "Initializer_expr",
						Expression: e
					});
				}, peg$c46 = function(e) {
					return addPositionInfo({
						type: "Initializer_array",
						Initializers: e
					});
				}, peg$c47 = function(e, r) {
					return [e].concat(r);
				}, peg$c48 = function(e) {
					return addPositionInfo({
						type: "IdentifierExpression",
						Identifier: e
					});
				}, peg$c49 = function(e) {
					return addPositionInfo({
						type: "ConstantExpression",
						Expression: e
					});
				}, peg$c50 = function(e) {
					return addPositionInfo({
						type: "StringLiteralExpression",
						value: e
					});
				}, peg$c51 = function(e) {
					return addPositionInfo({
						type: "ParenthesesExpression",
						Expression: e
					});
				}, peg$c52 = function(e, r) {
					return [0, r];
				}, peg$c53 = function(e, r) {
					return [1, r || []];
				}, peg$c54 = function(e, r) {
					return [2, r];
				}, peg$c55 = function(e, r) {
					return [3, r];
				}, peg$c56 = function(e, r) {
					return [4];
				}, peg$c57 = function(e, r) {
					return [5];
				}, peg$c58 = function(e, r) {
					if (r.length > 0) {
						for (var p = addPositionInfo({ Expression: e }), i = 0; i < r.length; i++) {
							var n = r[i][1];
							switch (r[i][0]) {
								case 0:
									p.type = "PostfixExpression_ArrayAccess", p.index = n;
									break;
								case 1:
									p.type = "PostfixExpression_MethodInvocation", p.args = n;
									break;
								case 2:
									p.type = "PostfixExpression_MemberAccess", p.member = n;
									break;
								case 3:
									p.type = "PostfixExpression_MemberPointerAccess", p.member = n;
									break;
								case 4:
									p.type = "PostfixExpression_PostIncrement";
									break;
								case 5:
									p.type = "PostfixExpression_PostDecrement";
									break;
							}
							p = addPositionInfo({ Expression: p });
						}
						return p.Expression;
					} else return e;
				}, peg$c59 = function(e, r) {
					for (var p = [e], i = 0; i < r.length; i++) p.push(r[i][1]);
					return p;
				}, peg$c60 = function(e) {
					return addPositionInfo({
						type: "UnaryExpression_PreIncrement",
						Expression: e
					});
				}, peg$c61 = function(e) {
					return addPositionInfo({
						type: "UnaryExpression_PreDecrement",
						Expression: e
					});
				}, peg$c62 = function(e, r) {
					return addPositionInfo({
						type: "UnaryExpression",
						op: e,
						Expression: r
					});
				}, peg$c63 = function(e) {
					return addPositionInfo({
						type: "UnaryExpression_Sizeof_Expr",
						Expression: e
					});
				}, peg$c64 = function(e) {
					return addPositionInfo({
						type: "UnaryExpression_Sizeof_Type",
						TypeName: e
					});
				}, peg$c65 = function(e, r) {
					return addPositionInfo({
						type: "CastExpression",
						TypeName: e[1],
						Expression: r
					});
				}, peg$c66 = function(e, r) {
					return buildRecursiveBinop(e, r);
				}, peg$c67 = function(e, r) {
					for (var p = e, i = 0; i < r.length; i++) p = addPositionInfo({
						type: "ConditionalExpression",
						cond: p,
						t: r[i][1],
						f: r[i][3]
					});
					return p;
				}, peg$c68 = function(e, r, p) {
					return addPositionInfo({
						type: "BinOpExpression",
						op: r,
						left: e,
						right: p
					});
				}, peg$c69 = function(e) {
					return e.join("");
				}, peg$c70 = /^[ \n\r\t\x0B\f]/, peg$c71 = {
					type: "class",
					value: "[ \\n\\r\\t\\u000B\\u000C]",
					description: "[ \\n\\r\\t\\u000B\\u000C]"
				}, peg$c72 = "/*", peg$c73 = {
					type: "literal",
					value: "/*",
					description: "\"/*\""
				}, peg$c74 = "*/", peg$c75 = {
					type: "literal",
					value: "*/",
					description: "\"*/\""
				}, peg$c76 = function(e) {
					return e.join("");
				}, peg$c77 = "//", peg$c78 = {
					type: "literal",
					value: "//",
					description: "\"//\""
				}, peg$c79 = `
`, peg$c80 = {
					type: "literal",
					value: `
`,
					description: "\"\\n\""
				}, peg$c81 = "auto", peg$c82 = {
					type: "literal",
					value: "auto",
					description: "\"auto\""
				}, peg$c83 = "break", peg$c84 = {
					type: "literal",
					value: "break",
					description: "\"break\""
				}, peg$c85 = "case", peg$c86 = {
					type: "literal",
					value: "case",
					description: "\"case\""
				}, peg$c87 = "char", peg$c88 = {
					type: "literal",
					value: "char",
					description: "\"char\""
				}, peg$c89 = "const", peg$c90 = {
					type: "literal",
					value: "const",
					description: "\"const\""
				}, peg$c91 = "continue", peg$c92 = {
					type: "literal",
					value: "continue",
					description: "\"continue\""
				}, peg$c93 = "default", peg$c94 = {
					type: "literal",
					value: "default",
					description: "\"default\""
				}, peg$c95 = "double", peg$c96 = {
					type: "literal",
					value: "double",
					description: "\"double\""
				}, peg$c97 = "do", peg$c98 = {
					type: "literal",
					value: "do",
					description: "\"do\""
				}, peg$c99 = "else", peg$c100 = {
					type: "literal",
					value: "else",
					description: "\"else\""
				}, peg$c101 = "enum", peg$c102 = {
					type: "literal",
					value: "enum",
					description: "\"enum\""
				}, peg$c103 = "extern", peg$c104 = {
					type: "literal",
					value: "extern",
					description: "\"extern\""
				}, peg$c105 = "float", peg$c106 = {
					type: "literal",
					value: "float",
					description: "\"float\""
				}, peg$c107 = "for", peg$c108 = {
					type: "literal",
					value: "for",
					description: "\"for\""
				}, peg$c109 = "goto", peg$c110 = {
					type: "literal",
					value: "goto",
					description: "\"goto\""
				}, peg$c111 = "if", peg$c112 = {
					type: "literal",
					value: "if",
					description: "\"if\""
				}, peg$c113 = "int", peg$c114 = {
					type: "literal",
					value: "int",
					description: "\"int\""
				}, peg$c115 = "inline", peg$c116 = {
					type: "literal",
					value: "inline",
					description: "\"inline\""
				}, peg$c117 = "long", peg$c118 = {
					type: "literal",
					value: "long",
					description: "\"long\""
				}, peg$c119 = "register", peg$c120 = {
					type: "literal",
					value: "register",
					description: "\"register\""
				}, peg$c121 = "restrict", peg$c122 = {
					type: "literal",
					value: "restrict",
					description: "\"restrict\""
				}, peg$c123 = "return", peg$c124 = {
					type: "literal",
					value: "return",
					description: "\"return\""
				}, peg$c125 = "short", peg$c126 = {
					type: "literal",
					value: "short",
					description: "\"short\""
				}, peg$c127 = "signed", peg$c128 = {
					type: "literal",
					value: "signed",
					description: "\"signed\""
				}, peg$c129 = "sizeof", peg$c130 = {
					type: "literal",
					value: "sizeof",
					description: "\"sizeof\""
				}, peg$c131 = "static", peg$c132 = {
					type: "literal",
					value: "static",
					description: "\"static\""
				}, peg$c133 = "struct", peg$c134 = {
					type: "literal",
					value: "struct",
					description: "\"struct\""
				}, peg$c135 = "switch", peg$c136 = {
					type: "literal",
					value: "switch",
					description: "\"switch\""
				}, peg$c137 = "typedef", peg$c138 = {
					type: "literal",
					value: "typedef",
					description: "\"typedef\""
				}, peg$c139 = "union", peg$c140 = {
					type: "literal",
					value: "union",
					description: "\"union\""
				}, peg$c141 = "unsigned", peg$c142 = {
					type: "literal",
					value: "unsigned",
					description: "\"unsigned\""
				}, peg$c143 = "void", peg$c144 = {
					type: "literal",
					value: "void",
					description: "\"void\""
				}, peg$c145 = "volatile", peg$c146 = {
					type: "literal",
					value: "volatile",
					description: "\"volatile\""
				}, peg$c147 = "while", peg$c148 = {
					type: "literal",
					value: "while",
					description: "\"while\""
				}, peg$c149 = "_Bool", peg$c150 = {
					type: "literal",
					value: "_Bool",
					description: "\"_Bool\""
				}, peg$c151 = "_Complex", peg$c152 = {
					type: "literal",
					value: "_Complex",
					description: "\"_Complex\""
				}, peg$c153 = "_stdcall", peg$c154 = {
					type: "literal",
					value: "_stdcall",
					description: "\"_stdcall\""
				}, peg$c155 = "__declspec", peg$c156 = {
					type: "literal",
					value: "__declspec",
					description: "\"__declspec\""
				}, peg$c157 = "__attribute__", peg$c158 = {
					type: "literal",
					value: "__attribute__",
					description: "\"__attribute__\""
				}, peg$c159 = "namespace", peg$c160 = {
					type: "literal",
					value: "namespace",
					description: "\"namespace\""
				}, peg$c161 = "using", peg$c162 = {
					type: "literal",
					value: "using",
					description: "\"using\""
				}, peg$c163 = "true", peg$c164 = {
					type: "literal",
					value: "true",
					description: "\"true\""
				}, peg$c165 = "false", peg$c166 = {
					type: "literal",
					value: "false",
					description: "\"false\""
				}, peg$c167 = "_Imaginary", peg$c168 = {
					type: "literal",
					value: "_Imaginary",
					description: "\"_Imaginary\""
				}, peg$c169 = function(e, r, p) {
					for (var i = e ? "global" : null, n = 0; n < r.length; n++) i = addPositionInfo({
						type: "ScopedIdentifier",
						scope: i,
						Identifier: r[n]
					});
					return addPositionInfo({
						type: "ScopedIdentifier",
						scope: i,
						Identifier: p
					});
				}, peg$c170 = function(e, r) {
					return e + r.join("");
				}, peg$c171 = /^[a-z]/, peg$c172 = {
					type: "class",
					value: "[a-z]",
					description: "[a-z]"
				}, peg$c173 = /^[A-Z]/, peg$c174 = {
					type: "class",
					value: "[A-Z]",
					description: "[A-Z]"
				}, peg$c175 = /^[_]/, peg$c176 = {
					type: "class",
					value: "[_]",
					description: "[_]"
				}, peg$c177 = /^[0-9]/, peg$c178 = {
					type: "class",
					value: "[0-9]",
					description: "[0-9]"
				}, peg$c179 = "\\u", peg$c180 = {
					type: "literal",
					value: "\\u",
					description: "\"\\\\u\""
				}, peg$c181 = function(a) {
					return eval("\"\\u" + a.join("") + "\"");
				}, peg$c182 = "\\U", peg$c183 = {
					type: "literal",
					value: "\\U",
					description: "\"\\\\U\""
				}, peg$c184 = function(a, b) {
					return eval("\"\\U" + a.join("") + b.join("") + "\"");
				}, peg$c185 = function(e) {
					return addPositionInfo({
						type: "BooleanConstant",
						value: e
					});
				}, peg$c186 = /^[1-9]/, peg$c187 = {
					type: "class",
					value: "[1-9]",
					description: "[1-9]"
				}, peg$c188 = function(e, r) {
					return addPositionInfo({
						type: "DecimalConstant",
						value: e + r.join("")
					});
				}, peg$c189 = "0", peg$c190 = {
					type: "literal",
					value: "0",
					description: "\"0\""
				}, peg$c191 = /^[0-7]/, peg$c192 = {
					type: "class",
					value: "[0-7]",
					description: "[0-7]"
				}, peg$c193 = function(e) {
					return e.length > 0 ? addPositionInfo({
						type: "OctalConstant",
						value: e.join("")
					}) : addPositionInfo({
						type: "OctalConstant",
						value: "0"
					});
				}, peg$c194 = function(e) {
					return addPositionInfo({
						type: "HexConstant",
						value: e.join("")
					});
				}, peg$c195 = "0x", peg$c196 = {
					type: "literal",
					value: "0x",
					description: "\"0x\""
				}, peg$c197 = "0X", peg$c198 = {
					type: "literal",
					value: "0X",
					description: "\"0X\""
				}, peg$c199 = /^[a-f]/, peg$c200 = {
					type: "class",
					value: "[a-f]",
					description: "[a-f]"
				}, peg$c201 = /^[A-F]/, peg$c202 = {
					type: "class",
					value: "[A-F]",
					description: "[A-F]"
				}, peg$c203 = "0b", peg$c204 = {
					type: "literal",
					value: "0b",
					description: "\"0b\""
				}, peg$c205 = /^[0-1]/, peg$c206 = {
					type: "class",
					value: "[0-1]",
					description: "[0-1]"
				}, peg$c207 = function(e) {
					return addPositionInfo({
						type: "BinaryConstant",
						value: e.join("")
					});
				}, peg$c208 = /^[uU]/, peg$c209 = {
					type: "class",
					value: "[uU]",
					description: "[uU]"
				}, peg$c210 = "ll", peg$c211 = {
					type: "literal",
					value: "ll",
					description: "\"ll\""
				}, peg$c212 = "LL", peg$c213 = {
					type: "literal",
					value: "LL",
					description: "\"LL\""
				}, peg$c214 = /^[lL]/, peg$c215 = {
					type: "class",
					value: "[lL]",
					description: "[lL]"
				}, peg$c216 = function(e, r) {
					return r ? addPositionInfo({
						type: "FloatConstant",
						Expression: e
					}) : e;
				}, peg$c217 = function(e, r) {
					return addPositionInfo({
						type: "DecimalFloatConstant",
						value: e + r || ""
					});
				}, peg$c218 = function(e, r) {
					return addPositionInfo({
						type: "DecimalFloatConstant",
						value: e.join("") + r
					});
				}, peg$c219 = function(e, r, p) {
					return addPositionInfo({
						type: "HexFloatConstant",
						value: e + r + p || ""
					});
				}, peg$c220 = function(e, r, p) {
					return addPositionInfo({
						type: "HexFloatConstant",
						value: e + r.join("") + p
					});
				}, peg$c221 = ".", peg$c222 = {
					type: "literal",
					value: ".",
					description: "\".\""
				}, peg$c223 = function(e, r) {
					return e.join("") + "." + r.join("");
				}, peg$c224 = function(e) {
					return e.join("") + ".";
				}, peg$c225 = /^[eE]/, peg$c226 = {
					type: "class",
					value: "[eE]",
					description: "[eE]"
				}, peg$c227 = /^[+\-]/, peg$c228 = {
					type: "class",
					value: "[+\\-]",
					description: "[+\\-]"
				}, peg$c229 = function(e, r, p) {
					return e + (r || "") + p.join("");
				}, peg$c230 = /^[pP]/, peg$c231 = {
					type: "class",
					value: "[pP]",
					description: "[pP]"
				}, peg$c232 = function(e, r) {
					return e + r.join("");
				}, peg$c233 = /^[flFL]/, peg$c234 = {
					type: "class",
					value: "[flFL]",
					description: "[flFL]"
				}, peg$c235 = function(e) {
					return addPositionInfo({
						type: "EnumerationConstant",
						Identifier: e
					});
				}, peg$c236 = "L", peg$c237 = {
					type: "literal",
					value: "L",
					description: "\"L\""
				}, peg$c238 = "'", peg$c239 = {
					type: "literal",
					value: "'",
					description: `"'"`
				}, peg$c240 = function(e) {
					return addPositionInfo({
						type: "CharacterConstant",
						Char: e
					});
				}, peg$c241 = /^['\n\\]/, peg$c242 = {
					type: "class",
					value: "['\\n\\\\]",
					description: "['\\n\\\\]"
				}, peg$c243 = "\\", peg$c244 = {
					type: "literal",
					value: "\\",
					description: "\"\\\\\""
				}, peg$c245 = /^['"?\\abfnrtv]/, peg$c246 = {
					type: "class",
					value: `['\\"?\\\\abfnrtv]`,
					description: `['\\"?\\\\abfnrtv]`
				}, peg$c247 = function(a, b) {
					return eval("\"" + a + b + "\"");
				}, peg$c248 = function(a, b, c, d) {
					var ret = "\"";
					return ret += a, ret += b, c && (ret += c), d && (ret += d), ret += "\"", eval(ret);
				}, peg$c249 = "\\x", peg$c250 = {
					type: "literal",
					value: "\\x",
					description: "\"\\\\x\""
				}, peg$c251 = function(a, b) {
					return eval("\"" + a + b.join("") + "\"");
				}, peg$c252 = "u8", peg$c253 = {
					type: "literal",
					value: "u8",
					description: "\"u8\""
				}, peg$c254 = "u", peg$c255 = {
					type: "literal",
					value: "u",
					description: "\"u\""
				}, peg$c256 = "U", peg$c257 = {
					type: "literal",
					value: "U",
					description: "\"U\""
				}, peg$c258 = function(e, r) {
					return addPositionInfo({
						type: "StringLiteral",
						prefix: e,
						value: r
					});
				}, peg$c259 = "R", peg$c260 = {
					type: "literal",
					value: "R",
					description: "\"R\""
				}, peg$c261 = /^["]/, peg$c262 = {
					type: "class",
					value: "[\"]",
					description: "[\"]"
				}, peg$c263 = function(e) {
					return e.join("");
				}, peg$c264 = /^["\n]/, peg$c265 = {
					type: "class",
					value: "[\\\"\\n]",
					description: "[\\\"\\n]"
				}, peg$c266 = /^["\n\\]/, peg$c267 = {
					type: "class",
					value: "[\\\"\\n\\\\]",
					description: "[\\\"\\n\\\\]"
				}, peg$c268 = "[", peg$c269 = {
					type: "literal",
					value: "[",
					description: "\"[\""
				}, peg$c270 = "]", peg$c271 = {
					type: "literal",
					value: "]",
					description: "\"]\""
				}, peg$c272 = "(", peg$c273 = {
					type: "literal",
					value: "(",
					description: "\"(\""
				}, peg$c274 = ")", peg$c275 = {
					type: "literal",
					value: ")",
					description: "\")\""
				}, peg$c276 = "{", peg$c277 = {
					type: "literal",
					value: "{",
					description: "\"{\""
				}, peg$c278 = "}", peg$c279 = {
					type: "literal",
					value: "}",
					description: "\"}\""
				}, peg$c280 = "->", peg$c281 = {
					type: "literal",
					value: "->",
					description: "\"->\""
				}, peg$c282 = "++", peg$c283 = {
					type: "literal",
					value: "++",
					description: "\"++\""
				}, peg$c284 = "--", peg$c285 = {
					type: "literal",
					value: "--",
					description: "\"--\""
				}, peg$c286 = "&", peg$c287 = {
					type: "literal",
					value: "&",
					description: "\"&\""
				}, peg$c288 = /^[&]/, peg$c289 = {
					type: "class",
					value: "[&]",
					description: "[&]"
				}, peg$c290 = "*", peg$c291 = {
					type: "literal",
					value: "*",
					description: "\"*\""
				}, peg$c292 = /^[=]/, peg$c293 = {
					type: "class",
					value: "[=]",
					description: "[=]"
				}, peg$c294 = "+", peg$c295 = {
					type: "literal",
					value: "+",
					description: "\"+\""
				}, peg$c296 = /^[+=]/, peg$c297 = {
					type: "class",
					value: "[+=]",
					description: "[+=]"
				}, peg$c298 = "-", peg$c299 = {
					type: "literal",
					value: "-",
					description: "\"-\""
				}, peg$c300 = /^[\-=>]/, peg$c301 = {
					type: "class",
					value: "[\\-=>]",
					description: "[\\-=>]"
				}, peg$c302 = "~", peg$c303 = {
					type: "literal",
					value: "~",
					description: "\"~\""
				}, peg$c304 = "!", peg$c305 = {
					type: "literal",
					value: "!",
					description: "\"!\""
				}, peg$c306 = "/", peg$c307 = {
					type: "literal",
					value: "/",
					description: "\"/\""
				}, peg$c308 = "%", peg$c309 = {
					type: "literal",
					value: "%",
					description: "\"%\""
				}, peg$c310 = /^[=>]/, peg$c311 = {
					type: "class",
					value: "[=>]",
					description: "[=>]"
				}, peg$c312 = "<<", peg$c313 = {
					type: "literal",
					value: "<<",
					description: "\"<<\""
				}, peg$c314 = ">>", peg$c315 = {
					type: "literal",
					value: ">>",
					description: "\">>\""
				}, peg$c316 = "<", peg$c317 = {
					type: "literal",
					value: "<",
					description: "\"<\""
				}, peg$c318 = ">", peg$c319 = {
					type: "literal",
					value: ">",
					description: "\">\""
				}, peg$c320 = "<=", peg$c321 = {
					type: "literal",
					value: "<=",
					description: "\"<=\""
				}, peg$c322 = ">=", peg$c323 = {
					type: "literal",
					value: ">=",
					description: "\">=\""
				}, peg$c324 = "==", peg$c325 = {
					type: "literal",
					value: "==",
					description: "\"==\""
				}, peg$c326 = "!=", peg$c327 = {
					type: "literal",
					value: "!=",
					description: "\"!=\""
				}, peg$c328 = "^", peg$c329 = {
					type: "literal",
					value: "^",
					description: "\"^\""
				}, peg$c330 = "|", peg$c331 = {
					type: "literal",
					value: "|",
					description: "\"|\""
				}, peg$c332 = "&&", peg$c333 = {
					type: "literal",
					value: "&&",
					description: "\"&&\""
				}, peg$c334 = "||", peg$c335 = {
					type: "literal",
					value: "||",
					description: "\"||\""
				}, peg$c336 = "?", peg$c337 = {
					type: "literal",
					value: "?",
					description: "\"?\""
				}, peg$c338 = ":", peg$c339 = {
					type: "literal",
					value: ":",
					description: "\":\""
				}, peg$c340 = /^[>]/, peg$c341 = {
					type: "class",
					value: "[>]",
					description: "[>]"
				}, peg$c342 = ";", peg$c343 = {
					type: "literal",
					value: ";",
					description: "\";\""
				}, peg$c344 = "...", peg$c345 = {
					type: "literal",
					value: "...",
					description: "\"...\""
				}, peg$c346 = "=", peg$c347 = {
					type: "literal",
					value: "=",
					description: "\"=\""
				}, peg$c348 = "*=", peg$c349 = {
					type: "literal",
					value: "*=",
					description: "\"*=\""
				}, peg$c350 = "/=", peg$c351 = {
					type: "literal",
					value: "/=",
					description: "\"/=\""
				}, peg$c352 = "%=", peg$c353 = {
					type: "literal",
					value: "%=",
					description: "\"%=\""
				}, peg$c354 = "+=", peg$c355 = {
					type: "literal",
					value: "+=",
					description: "\"+=\""
				}, peg$c356 = "-=", peg$c357 = {
					type: "literal",
					value: "-=",
					description: "\"-=\""
				}, peg$c358 = "<<=", peg$c359 = {
					type: "literal",
					value: "<<=",
					description: "\"<<=\""
				}, peg$c360 = ">>=", peg$c361 = {
					type: "literal",
					value: ">>=",
					description: "\">>=\""
				}, peg$c362 = "&=", peg$c363 = {
					type: "literal",
					value: "&=",
					description: "\"&=\""
				}, peg$c364 = "^=", peg$c365 = {
					type: "literal",
					value: "^=",
					description: "\"^=\""
				}, peg$c366 = "|=", peg$c367 = {
					type: "literal",
					value: "|=",
					description: "\"|=\""
				}, peg$c368 = ",", peg$c369 = {
					type: "literal",
					value: ",",
					description: "\",\""
				}, peg$c370 = "::", peg$c371 = {
					type: "literal",
					value: "::",
					description: "\"::\""
				}, peg$c372 = {
					type: "any",
					description: "any character"
				}, peg$currPos = 0, peg$savedPos = 0, peg$posDetailsCache = [{
					line: 1,
					column: 1,
					seenCR: !1
				}], peg$maxFailPos = 0, peg$maxFailExpected = [], peg$silentFails = 0, peg$result;
				if ("startRule" in options) {
					if (!(options.startRule in peg$startRuleFunctions)) throw new Error(`Can't start parsing from rule "` + options.startRule + "\".");
					peg$startRuleFunction = peg$startRuleFunctions[options.startRule];
				}
				function text() {
					return input.substring(peg$savedPos, peg$currPos);
				}
				function location() {
					return peg$computeLocation(peg$savedPos, peg$currPos);
				}
				function expected(e) {
					throw peg$buildException(null, [{
						type: "other",
						description: e
					}], input.substring(peg$savedPos, peg$currPos), peg$computeLocation(peg$savedPos, peg$currPos));
				}
				function error(e) {
					throw peg$buildException(e, null, input.substring(peg$savedPos, peg$currPos), peg$computeLocation(peg$savedPos, peg$currPos));
				}
				function peg$computePosDetails(e) {
					var r = peg$posDetailsCache[e], p, i;
					if (r) return r;
					for (p = e - 1; !peg$posDetailsCache[p];) p--;
					for (r = peg$posDetailsCache[p], r = {
						line: r.line,
						column: r.column,
						seenCR: r.seenCR
					}; p < e;) i = input.charAt(p), i === `
` ? (r.seenCR || r.line++, r.column = 1, r.seenCR = !1) : i === "\r" || i === "\u2028" || i === "\u2029" ? (r.line++, r.column = 1, r.seenCR = !0) : (r.column++, r.seenCR = !1), p++;
					return peg$posDetailsCache[e] = r, r;
				}
				function peg$computeLocation(e, r) {
					var p = peg$computePosDetails(e), i = peg$computePosDetails(r);
					return {
						start: {
							offset: e,
							line: p.line,
							column: p.column
						},
						end: {
							offset: r,
							line: i.line,
							column: i.column
						}
					};
				}
				function peg$fail(e) {
					peg$currPos < peg$maxFailPos || (peg$currPos > peg$maxFailPos && (peg$maxFailPos = peg$currPos, peg$maxFailExpected = []), peg$maxFailExpected.push(e));
				}
				function peg$buildException(e, r, p, i) {
					function n(F) {
						var l = 1;
						for (F.sort(function(u, f) {
							return u.description < f.description ? -1 : u.description > f.description ? 1 : 0;
						}); l < F.length;) F[l - 1] === F[l] ? F.splice(l, 1) : l++;
					}
					function $(F, l) {
						function u(y) {
							function T(m) {
								return m.charCodeAt(0).toString(16).toUpperCase();
							}
							return y.replace(/\\/g, "\\\\").replace(/"/g, "\\\"").replace(/\x08/g, "\\b").replace(/\t/g, "\\t").replace(/\n/g, "\\n").replace(/\f/g, "\\f").replace(/\r/g, "\\r").replace(/[\x00-\x07\x0B\x0E\x0F]/g, function(m) {
								return "\\x0" + T(m);
							}).replace(/[\x10-\x1F\x80-\xFF]/g, function(m) {
								return "\\x" + T(m);
							}).replace(/[\u0100-\u0FFF]/g, function(m) {
								return "\\u0" + T(m);
							}).replace(/[\u1000-\uFFFF]/g, function(m) {
								return "\\u" + T(m);
							});
						}
						var f = new Array(F.length), E, L, h;
						for (h = 0; h < F.length; h++) f[h] = F[h].description;
						return E = F.length > 1 ? f.slice(0, -1).join(", ") + " or " + f[F.length - 1] : f[0], L = l ? "\"" + u(l) + "\"" : "end of input", "Expected " + E + " but " + L + " found.";
					}
					return r !== null && n(r), new peg$SyntaxError(e !== null ? e : $(r, p), r, p, i);
				}
				function peg$parseTranslationUnit() {
					var e = peg$currPos, r = peg$parseSpacing(), p, i;
					if (r !== peg$FAILED) {
						if (p = [], i = peg$parseExternalDeclaration(), i !== peg$FAILED) for (; i !== peg$FAILED;) p.push(i), i = peg$parseExternalDeclaration();
						else p = peg$FAILED;
						p !== peg$FAILED ? (i = peg$parseEOT(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c0(p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseExternalDeclaration() {
					var e = peg$parseNamespace();
					return e === peg$FAILED && (e = peg$parseTypedefDeclaration(), e === peg$FAILED && (e = peg$parseFunctionDefinition(), e === peg$FAILED && (e = peg$parseDeclaration()))), e;
				}
				function peg$parseNamespace() {
					var e = peg$parseNamespaceDefinition();
					return e === peg$FAILED && (e = peg$parseUsingDirective(), e === peg$FAILED && (e = peg$parseUsingDeclaration(), e === peg$FAILED && (e = peg$parseNamespaceAliasDefinition()))), e;
				}
				function peg$parseNamespaceDefinition() {
					var e = peg$currPos, r = peg$parseNAMESPACE(), p, i, n, $;
					if (r !== peg$FAILED) if (p = peg$parseIdentifier(), p !== peg$FAILED) if (i = peg$parseLWING(), i !== peg$FAILED) {
						if (n = [], $ = peg$parseExternalDeclaration(), $ !== peg$FAILED) for (; $ !== peg$FAILED;) n.push($), $ = peg$parseExternalDeclaration();
						else n = peg$FAILED;
						n !== peg$FAILED ? ($ = peg$parseRWING(), $ !== peg$FAILED ? (peg$savedPos = e, r = peg$c1(p, n), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					else peg$currPos = e, e = peg$FAILED;
					else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseUsingDirective() {
					var e = peg$currPos, r = peg$parseUSING(), p, i, n;
					return r !== peg$FAILED ? (p = peg$parseNAMESPACE(), p !== peg$FAILED ? (i = peg$parseScopedIdentifier(), i !== peg$FAILED ? (n = peg$parseSEMI(), n !== peg$FAILED ? (peg$savedPos = e, r = peg$c2(i), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseUsingDeclaration() {
					var e = peg$currPos, r = peg$parseUSING(), p, i, n, $;
					return r !== peg$FAILED ? (p = peg$parseScopedIdentifier(), p !== peg$FAILED ? (i = peg$parseSCOPEOP(), i !== peg$FAILED ? (n = peg$parseIdentifier(), n !== peg$FAILED ? ($ = peg$parseSEMI(), $ !== peg$FAILED ? (peg$savedPos = e, r = peg$c3(p, n), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseNamespaceAliasDefinition() {
					var e = peg$currPos, r = peg$parseNAMESPACE(), p, i, n, $;
					return r !== peg$FAILED ? (p = peg$parseIdentifier(), p !== peg$FAILED ? (i = peg$parseEQU(), i !== peg$FAILED ? (n = peg$parseScopedIdentifier(), n !== peg$FAILED ? ($ = peg$parseSEMI(), $ !== peg$FAILED ? (peg$savedPos = e, r = peg$c4(p, n), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseTypedefDeclaration() {
					var e = peg$currPos, r = peg$parseTYPEDEF(), p, i, n, $, F, l;
					if (r !== peg$FAILED) if (p = peg$parseDeclarationSpecifiers(), p !== peg$FAILED) if (i = peg$parseDeclarator(), i !== peg$FAILED) {
						for (n = [], $ = peg$currPos, F = peg$parseCOMMA(), F !== peg$FAILED ? (l = peg$parseDeclarator(), l !== peg$FAILED ? (peg$savedPos = $, F = peg$c5(l, i), $ = F) : (peg$currPos = $, $ = peg$FAILED)) : (peg$currPos = $, $ = peg$FAILED); $ !== peg$FAILED;) n.push($), $ = peg$currPos, F = peg$parseCOMMA(), F !== peg$FAILED ? (l = peg$parseDeclarator(), l !== peg$FAILED ? (peg$savedPos = $, F = peg$c5(l, i), $ = F) : (peg$currPos = $, $ = peg$FAILED)) : (peg$currPos = $, $ = peg$FAILED);
						n !== peg$FAILED ? ($ = peg$parseSEMI(), $ !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(p, i, n), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					else peg$currPos = e, e = peg$FAILED;
					else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseFunctionDefinition() {
					var e = peg$currPos, r = peg$parseDeclarationSpecifiers(), p, i, n, $;
					return r !== peg$FAILED ? (p = peg$parseSTAR(), p === peg$FAILED && (p = null), p !== peg$FAILED ? (i = peg$parseFunctionDirectDeclarator(), i !== peg$FAILED ? (n = peg$currPos, $ = peg$parseSEMI(), $ !== peg$FAILED && (peg$savedPos = n, $ = peg$c7(r, p, i)), n = $, n === peg$FAILED && (n = peg$parseCompoundStatement()), n !== peg$FAILED ? (peg$savedPos = e, r = peg$c8(r, p, i, n), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseDeclarationList() {
					var e = peg$currPos, r = [], p = peg$parseDeclaration();
					if (p !== peg$FAILED) for (; p !== peg$FAILED;) r.push(p), p = peg$parseDeclaration();
					else r = peg$FAILED;
					return r !== peg$FAILED && (peg$savedPos = e, r = peg$c9(r)), e = r, e;
				}
				function peg$parseStatementORDeclaration() {
					var e = peg$parseStatement();
					return e === peg$FAILED && (e = peg$parseDeclaration()), e;
				}
				function peg$parseStatement() {
					var e = peg$parseLabel();
					return e === peg$FAILED && (e = peg$parseCompoundStatement(), e === peg$FAILED && (e = peg$parseExpressionStatement(), e === peg$FAILED && (e = peg$parseSelectionStatement(), e === peg$FAILED && (e = peg$parseIterationStatement(), e === peg$FAILED && (e = peg$parseJumpStatement()))))), e;
				}
				function peg$parseLabel() {
					var e = peg$currPos, r = peg$parseCASE(), p, i;
					return r !== peg$FAILED ? (p = peg$parseConditionalExpression(), p !== peg$FAILED ? (i = peg$parseCOLON(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c10(p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e === peg$FAILED && (e = peg$currPos, r = peg$parseDEFAULT(), r !== peg$FAILED ? (p = peg$parseCOLON(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c11(), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)), e;
				}
				function peg$parseCompoundStatement() {
					var e = peg$currPos, r = peg$parseLWING(), p, i;
					if (r !== peg$FAILED) {
						for (p = [], i = peg$parseStatement(), i === peg$FAILED && (i = peg$parseDeclaration()); i !== peg$FAILED;) p.push(i), i = peg$parseStatement(), i === peg$FAILED && (i = peg$parseDeclaration());
						p !== peg$FAILED ? (i = peg$parseRWING(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c12(p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseExpressionStatement() {
					var e = peg$currPos, r = peg$parseExpression(), p;
					return r === peg$FAILED && (r = null), r !== peg$FAILED ? (p = peg$parseSEMI(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c13(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseSelectionStatement() {
					var e = peg$currPos, r = peg$parseIF(), p, i, n, $, F, l, u;
					return r !== peg$FAILED ? (p = peg$parseLPAR(), p !== peg$FAILED ? (i = peg$parseExpression(), i !== peg$FAILED ? (n = peg$parseRPAR(), n !== peg$FAILED ? ($ = peg$parseStatement(), $ !== peg$FAILED ? (F = peg$currPos, l = peg$parseELSE(), l !== peg$FAILED ? (u = peg$parseStatement(), u !== peg$FAILED ? (l = [l, u], F = l) : (peg$currPos = F, F = peg$FAILED)) : (peg$currPos = F, F = peg$FAILED), F === peg$FAILED && (F = null), F !== peg$FAILED ? (peg$savedPos = e, r = peg$c14(i, $, F), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e === peg$FAILED && (e = peg$currPos, r = peg$parseSWITCH(), r !== peg$FAILED ? (p = peg$parseLPAR(), p !== peg$FAILED ? (i = peg$parseExpression(), i !== peg$FAILED ? (n = peg$parseRPAR(), n !== peg$FAILED ? ($ = peg$parseStatement(), $ !== peg$FAILED ? (peg$savedPos = e, r = peg$c15(i, $), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)), e;
				}
				function peg$parseIterationStatement() {
					var e = peg$currPos, r = peg$parseWHILE(), p, i, n, $, F, l, u;
					return r !== peg$FAILED ? (p = peg$parseLPAR(), p !== peg$FAILED ? (i = peg$parseExpression(), i !== peg$FAILED ? (n = peg$parseRPAR(), n !== peg$FAILED ? ($ = peg$parseStatement(), $ !== peg$FAILED ? (peg$savedPos = e, r = peg$c16(i, $), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e === peg$FAILED && (e = peg$currPos, r = peg$parseDO(), r !== peg$FAILED ? (p = peg$parseStatement(), p !== peg$FAILED ? (i = peg$parseWHILE(), i !== peg$FAILED ? (n = peg$parseLPAR(), n !== peg$FAILED ? ($ = peg$parseExpression(), $ !== peg$FAILED ? (F = peg$parseRPAR(), F !== peg$FAILED ? (l = peg$parseSEMI(), l !== peg$FAILED ? (peg$savedPos = e, r = peg$c17(p, $), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e === peg$FAILED && (e = peg$currPos, r = peg$parseFOR(), r !== peg$FAILED ? (p = peg$parseLPAR(), p !== peg$FAILED ? (i = peg$parseDeclaration(), i === peg$FAILED && (i = peg$parseExpressionStatement()), i === peg$FAILED && (i = null), i !== peg$FAILED ? (n = peg$parseExpression(), n === peg$FAILED && (n = null), n !== peg$FAILED ? ($ = peg$parseSEMI(), $ !== peg$FAILED ? (F = peg$parseExpression(), F === peg$FAILED && (F = null), F !== peg$FAILED ? (l = peg$parseRPAR(), l !== peg$FAILED ? (u = peg$parseStatement(), u !== peg$FAILED ? (peg$savedPos = e, r = peg$c18(i, n, F, u), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED))), e;
				}
				function peg$parseJumpStatement() {
					var e = peg$currPos, r = peg$parseGOTO(), p, i;
					return r !== peg$FAILED ? (p = peg$parseIdentifier(), p !== peg$FAILED ? (i = peg$parseSEMI(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c19(p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e === peg$FAILED && (e = peg$currPos, r = peg$parseCONTINUE(), r !== peg$FAILED ? (p = peg$parseSEMI(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c20(), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e === peg$FAILED && (e = peg$currPos, r = peg$parseBREAK(), r !== peg$FAILED ? (p = peg$parseSEMI(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c21(), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e === peg$FAILED && (e = peg$currPos, r = peg$parseRETURN(), r !== peg$FAILED ? (p = peg$parseExpression(), p === peg$FAILED && (p = null), p !== peg$FAILED ? (i = peg$parseSEMI(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c22(p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)))), e;
				}
				function peg$parseDeclaration() {
					var e = peg$currPos, r = peg$parseDeclarationSpecifiers(), p, i;
					return r !== peg$FAILED ? (p = peg$parseInitDeclaratorList(), p === peg$FAILED && (p = null), p !== peg$FAILED ? (i = peg$parseSEMI(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c23(r, p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseDeclarationSpecifiers() {
					var e = peg$currPos, r = peg$currPos, p = [], i = peg$parseStorageClassSpecifier(), n, $;
					for (i === peg$FAILED && (i = peg$parseTypeQualifier(), i === peg$FAILED && (i = peg$parseFunctionSpecifier())); i !== peg$FAILED;) p.push(i), i = peg$parseStorageClassSpecifier(), i === peg$FAILED && (i = peg$parseTypeQualifier(), i === peg$FAILED && (i = peg$parseFunctionSpecifier()));
					if (p !== peg$FAILED) if (i = peg$parseIdentifier(), i !== peg$FAILED) {
						for (n = [], $ = peg$parseStorageClassSpecifier(), $ === peg$FAILED && ($ = peg$parseTypeQualifier(), $ === peg$FAILED && ($ = peg$parseFunctionSpecifier())); $ !== peg$FAILED;) n.push($), $ = peg$parseStorageClassSpecifier(), $ === peg$FAILED && ($ = peg$parseTypeQualifier(), $ === peg$FAILED && ($ = peg$parseFunctionSpecifier()));
						n !== peg$FAILED ? (peg$savedPos = r, p = peg$c24(p, i, n), r = p) : (peg$currPos = r, r = peg$FAILED);
					} else peg$currPos = r, r = peg$FAILED;
					else peg$currPos = r, r = peg$FAILED;
					if (r !== peg$FAILED && (peg$savedPos = e, r = peg$c25(r)), e = r, e === peg$FAILED) {
						if (e = peg$currPos, r = [], p = peg$currPos, i = peg$parseStorageClassSpecifier(), i !== peg$FAILED && (peg$savedPos = p, i = peg$c26(i)), p = i, p === peg$FAILED && (p = peg$currPos, i = peg$parseTypeSpecifier(), i !== peg$FAILED && (peg$savedPos = p, i = peg$c26(i)), p = i, p === peg$FAILED && (p = peg$currPos, i = peg$parseTypeQualifier(), i !== peg$FAILED && (peg$savedPos = p, i = peg$c26(i)), p = i, p === peg$FAILED && (p = peg$currPos, i = peg$parseFunctionSpecifier(), i !== peg$FAILED && (peg$savedPos = p, i = peg$c26(i)), p = i))), p !== peg$FAILED) for (; p !== peg$FAILED;) r.push(p), p = peg$currPos, i = peg$parseStorageClassSpecifier(), i !== peg$FAILED && (peg$savedPos = p, i = peg$c26(i)), p = i, p === peg$FAILED && (p = peg$currPos, i = peg$parseTypeSpecifier(), i !== peg$FAILED && (peg$savedPos = p, i = peg$c26(i)), p = i, p === peg$FAILED && (p = peg$currPos, i = peg$parseTypeQualifier(), i !== peg$FAILED && (peg$savedPos = p, i = peg$c26(i)), p = i, p === peg$FAILED && (p = peg$currPos, i = peg$parseFunctionSpecifier(), i !== peg$FAILED && (peg$savedPos = p, i = peg$c26(i)), p = i)));
						else r = peg$FAILED;
						r !== peg$FAILED && (peg$savedPos = e, r = peg$c27(r)), e = r;
					}
					return e;
				}
				function peg$parseInitDeclaratorList() {
					var e = peg$currPos, r = peg$parseInitDeclarator(), p, i, n, $;
					if (r !== peg$FAILED) {
						for (p = [], i = peg$currPos, n = peg$parseCOMMA(), n !== peg$FAILED ? ($ = peg$parseInitDeclarator(), $ !== peg$FAILED ? (peg$savedPos = i, n = peg$c28(r, $), i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, n = peg$parseCOMMA(), n !== peg$FAILED ? ($ = peg$parseInitDeclarator(), $ !== peg$FAILED ? (peg$savedPos = i, n = peg$c28(r, $), i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c29(r, p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseInitDeclarator() {
					var e = peg$currPos, r = peg$parseDeclarator(), p, i, n;
					return r !== peg$FAILED ? (p = peg$currPos, i = peg$parseEQU(), i !== peg$FAILED ? (n = peg$parseInitializer(), n !== peg$FAILED ? (peg$savedPos = p, i = peg$c28(r, n), p = i) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED), p === peg$FAILED && (p = null), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c30(r, p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseStorageClassSpecifier() {
					var e = peg$currPos, r = peg$parseEXTERN(), p, i, n, $, F, l, u;
					if (r === peg$FAILED && (r = peg$parseSTATIC(), r === peg$FAILED && (r = peg$parseAUTO(), r === peg$FAILED && (r = peg$parseREGISTER(), r === peg$FAILED)))) if (r = peg$currPos, p = peg$parseATTRIBUTE(), p !== peg$FAILED) if (i = peg$parseLPAR(), i !== peg$FAILED) if (n = peg$parseLPAR(), n !== peg$FAILED) {
						for ($ = [], F = peg$currPos, l = peg$currPos, peg$silentFails++, u = peg$parseRPAR(), peg$silentFails--, u === peg$FAILED ? l = void 0 : (peg$currPos = l, l = peg$FAILED), l !== peg$FAILED ? (u = peg$parse_(), u !== peg$FAILED ? (l = [l, u], F = l) : (peg$currPos = F, F = peg$FAILED)) : (peg$currPos = F, F = peg$FAILED); F !== peg$FAILED;) $.push(F), F = peg$currPos, l = peg$currPos, peg$silentFails++, u = peg$parseRPAR(), peg$silentFails--, u === peg$FAILED ? l = void 0 : (peg$currPos = l, l = peg$FAILED), l !== peg$FAILED ? (u = peg$parse_(), u !== peg$FAILED ? (l = [l, u], F = l) : (peg$currPos = F, F = peg$FAILED)) : (peg$currPos = F, F = peg$FAILED);
						$ !== peg$FAILED ? (F = peg$parseRPAR(), F !== peg$FAILED ? (l = peg$parseRPAR(), l !== peg$FAILED ? (p = [
							p,
							i,
							n,
							$,
							F,
							l
						], r = p) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED);
					} else peg$currPos = r, r = peg$FAILED;
					else peg$currPos = r, r = peg$FAILED;
					else peg$currPos = r, r = peg$FAILED;
					return r !== peg$FAILED && (peg$savedPos = e, r = peg$c31(r)), e = r, e;
				}
				function peg$parseTypeSpecifier() {
					var e = peg$currPos, r = peg$parseVOID();
					return r === peg$FAILED && (r = peg$parseCHAR(), r === peg$FAILED && (r = peg$parseSHORT(), r === peg$FAILED && (r = peg$parseINT(), r === peg$FAILED && (r = peg$parseLONG(), r === peg$FAILED && (r = peg$parseFLOAT(), r === peg$FAILED && (r = peg$parseDOUBLE(), r === peg$FAILED && (r = peg$parseSIGNED(), r === peg$FAILED && (r = peg$parseUNSIGNED(), r === peg$FAILED && (r = peg$parseBOOL(), r === peg$FAILED && (r = peg$parseCOMPLEX(), r === peg$FAILED && (r = peg$parseStructOrUnionSpecifier(), r === peg$FAILED && (r = peg$parseEnumSpecifier())))))))))))), r !== peg$FAILED && (peg$savedPos = e, r = peg$c31(r)), e = r, e;
				}
				function peg$parseStructOrUnionSpecifier() {
					var e = peg$currPos, r = peg$parseStructOrUnion(), p, i, n, $, F;
					if (r !== peg$FAILED) {
						if (p = peg$currPos, i = peg$parseIdentifier(), i === peg$FAILED && (i = null), i !== peg$FAILED) if (n = peg$parseLWING(), n !== peg$FAILED) {
							if ($ = [], F = peg$parseStructDeclaration(), F !== peg$FAILED) for (; F !== peg$FAILED;) $.push(F), F = peg$parseStructDeclaration();
							else $ = peg$FAILED;
							$ !== peg$FAILED ? (F = peg$parseRWING(), F !== peg$FAILED ? (peg$savedPos = p, i = peg$c27(i), p = i) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED);
						} else peg$currPos = p, p = peg$FAILED;
						else peg$currPos = p, p = peg$FAILED;
						p === peg$FAILED && (p = peg$parseIdentifier()), p !== peg$FAILED ? (r = [r, p], e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseStructOrUnion() {
					var e = peg$currPos, r = peg$parseSTRUCT();
					return r === peg$FAILED && (r = peg$parseUNION()), r !== peg$FAILED && (peg$savedPos = e, r = peg$c26(r)), e = r, e;
				}
				function peg$parseStructDeclaration() {
					var e = peg$currPos, r = peg$parseSpecifierQualifierList(), p, i;
					return r !== peg$FAILED ? (p = peg$parseStructDeclaratorList(), p !== peg$FAILED ? (i = peg$parseSEMI(), i !== peg$FAILED ? (r = [
						r,
						p,
						i
					], e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseSpecifierQualifierList() {
					for (var e = peg$currPos, r = [], p = peg$parseTypeQualifier(), i, n; p !== peg$FAILED;) r.push(p), p = peg$parseTypeQualifier();
					if (r !== peg$FAILED) if (p = peg$parseIdentifier(), p !== peg$FAILED) {
						for (i = [], n = peg$parseTypeQualifier(); n !== peg$FAILED;) i.push(n), n = peg$parseTypeQualifier();
						i !== peg$FAILED ? (r = [
							r,
							p,
							i
						], e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					else peg$currPos = e, e = peg$FAILED;
					if (e === peg$FAILED) if (e = [], r = peg$parseTypeSpecifier(), r === peg$FAILED && (r = peg$parseTypeQualifier()), r !== peg$FAILED) for (; r !== peg$FAILED;) e.push(r), r = peg$parseTypeSpecifier(), r === peg$FAILED && (r = peg$parseTypeQualifier());
					else e = peg$FAILED;
					return e;
				}
				function peg$parseStructDeclaratorList() {
					var e = peg$currPos, r = peg$parseStructDeclarator(), p, i, n, $;
					if (r !== peg$FAILED) {
						for (p = [], i = peg$currPos, n = peg$parseCOMMA(), n !== peg$FAILED ? ($ = peg$parseStructDeclarator(), $ !== peg$FAILED ? (n = [n, $], i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, n = peg$parseCOMMA(), n !== peg$FAILED ? ($ = peg$parseStructDeclarator(), $ !== peg$FAILED ? (n = [n, $], i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						p !== peg$FAILED ? (r = [r, p], e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseStructDeclarator() {
					var e = peg$currPos, r = peg$parseDeclarator(), p, i;
					return r === peg$FAILED && (r = null), r !== peg$FAILED ? (p = peg$parseCOLON(), p !== peg$FAILED ? (i = peg$parseConditionalExpression(), i !== peg$FAILED ? (r = [
						r,
						p,
						i
					], e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e === peg$FAILED && (e = peg$parseDeclarator()), e;
				}
				function peg$parseEnumSpecifier() {
					var e = peg$currPos, r = peg$parseENUM(), p, i, n, $, F, l;
					return r !== peg$FAILED ? (p = peg$currPos, i = peg$parseIdentifier(), i === peg$FAILED && (i = null), i !== peg$FAILED ? (n = peg$parseLWING(), n !== peg$FAILED ? ($ = peg$parseEnumeratorList(), $ !== peg$FAILED ? (F = peg$parseCOMMA(), F === peg$FAILED && (F = null), F !== peg$FAILED ? (l = peg$parseRWING(), l !== peg$FAILED ? (i = [
						i,
						n,
						$,
						F,
						l
					], p = i) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED), p === peg$FAILED && (p = peg$parseIdentifier()), p !== peg$FAILED ? (r = [r, p], e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseEnumeratorList() {
					var e = peg$currPos, r = peg$parseEnumerator(), p, i, n, $;
					if (r !== peg$FAILED) {
						for (p = [], i = peg$currPos, n = peg$parseCOMMA(), n !== peg$FAILED ? ($ = peg$parseEnumerator(), $ !== peg$FAILED ? (n = [n, $], i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, n = peg$parseCOMMA(), n !== peg$FAILED ? ($ = peg$parseEnumerator(), $ !== peg$FAILED ? (n = [n, $], i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						p !== peg$FAILED ? (r = [r, p], e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseEnumerator() {
					var e = peg$currPos, r = peg$parseEnumerationConstant(), p, i, n;
					return r !== peg$FAILED ? (p = peg$currPos, i = peg$parseEQU(), i !== peg$FAILED ? (n = peg$parseConditionalExpression(), n !== peg$FAILED ? (i = [i, n], p = i) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED), p === peg$FAILED && (p = null), p !== peg$FAILED ? (r = [r, p], e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseTypeQualifier() {
					var e = peg$currPos, r = peg$parseCONST();
					return r !== peg$FAILED && (peg$savedPos = e, r = peg$c31(r)), e = r, e;
				}
				function peg$parseFunctionSpecifier() {
					var e = peg$currPos, r = peg$parseINLINE();
					return r === peg$FAILED && (r = peg$parseSTDCALL()), r !== peg$FAILED && (peg$savedPos = e, r = peg$c31(r)), e = r, e;
				}
				function peg$parseFunctionDirectDeclarator() {
					var e = peg$currPos, r = peg$currPos, p = peg$parseIdentifier(), i, n, $;
					return p !== peg$FAILED && (peg$savedPos = r, p = peg$c32(p)), r = p, r === peg$FAILED && (r = peg$currPos, p = peg$parseLPAR(), p !== peg$FAILED ? (i = peg$parseDeclarator(), i !== peg$FAILED ? (n = peg$parseRPAR(), n !== peg$FAILED ? (peg$savedPos = r, p = peg$c26(i), r = p) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED)), r !== peg$FAILED ? (p = peg$currPos, i = peg$parseLPAR(), i !== peg$FAILED ? (n = peg$parseParameterTypeList(), n !== peg$FAILED ? ($ = peg$parseRPAR(), $ !== peg$FAILED ? (peg$savedPos = p, i = peg$c33(n), p = i) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c34(r, p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseDeclarator() {
					var e = peg$currPos, r = peg$parsePointer(), p;
					return r === peg$FAILED && (r = null), r !== peg$FAILED ? (p = peg$parseDirectDeclarator(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c35(r, p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseDirectDeclarator() {
					var e = peg$currPos, r = peg$currPos, p = peg$parseIdentifier(), i, n, $, F, l, u;
					if (p !== peg$FAILED && (peg$savedPos = r, p = peg$c32(p)), r = p, r === peg$FAILED && (r = peg$currPos, p = peg$parseLPAR(), p !== peg$FAILED ? (i = peg$parseDeclarator(), i !== peg$FAILED ? (n = peg$parseRPAR(), n !== peg$FAILED ? (peg$savedPos = r, p = peg$c26(i), r = p) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED)), r !== peg$FAILED) {
						if (p = [], i = peg$currPos, n = peg$parseLBRK(), n !== peg$FAILED) {
							for ($ = [], F = peg$parseTypeQualifier(); F !== peg$FAILED;) $.push(F), F = peg$parseTypeQualifier();
							$ !== peg$FAILED ? (F = peg$parseAssignmentExpression(), F === peg$FAILED && (F = null), F !== peg$FAILED ? (l = peg$parseRBRK(), l !== peg$FAILED ? (peg$savedPos = i, n = peg$c36($, F), i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						} else peg$currPos = i, i = peg$FAILED;
						if (i === peg$FAILED) {
							if (i = peg$currPos, n = peg$parseLBRK(), n !== peg$FAILED) if ($ = peg$parseSTATIC(), $ !== peg$FAILED) {
								for (F = [], l = peg$parseTypeQualifier(); l !== peg$FAILED;) F.push(l), l = peg$parseTypeQualifier();
								F !== peg$FAILED ? (l = peg$parseAssignmentExpression(), l !== peg$FAILED ? (u = peg$parseRBRK(), u !== peg$FAILED ? (peg$savedPos = i, n = peg$c37(F, l), i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
							} else peg$currPos = i, i = peg$FAILED;
							else peg$currPos = i, i = peg$FAILED;
							if (i === peg$FAILED) {
								if (i = peg$currPos, n = peg$parseLBRK(), n !== peg$FAILED) {
									if ($ = [], F = peg$parseTypeQualifier(), F !== peg$FAILED) for (; F !== peg$FAILED;) $.push(F), F = peg$parseTypeQualifier();
									else $ = peg$FAILED;
									$ !== peg$FAILED ? (F = peg$parseSTATIC(), F !== peg$FAILED ? (l = peg$parseAssignmentExpression(), l !== peg$FAILED ? (u = peg$parseRBRK(), u !== peg$FAILED ? (peg$savedPos = i, n = peg$c37($, l), i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
								} else peg$currPos = i, i = peg$FAILED;
								if (i === peg$FAILED) {
									if (i = peg$currPos, n = peg$parseLBRK(), n !== peg$FAILED) {
										for ($ = [], F = peg$parseTypeQualifier(); F !== peg$FAILED;) $.push(F), F = peg$parseTypeQualifier();
										$ !== peg$FAILED ? (F = peg$parseSTAR(), F !== peg$FAILED ? (l = peg$parseRBRK(), l !== peg$FAILED ? (peg$savedPos = i, n = peg$c38($), i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
									} else peg$currPos = i, i = peg$FAILED;
									i === peg$FAILED && (i = peg$currPos, n = peg$parseLPAR(), n !== peg$FAILED ? ($ = peg$parseParameterTypeList(), $ !== peg$FAILED ? (F = peg$parseRPAR(), F !== peg$FAILED ? (peg$savedPos = i, n = peg$c33($), i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED), i === peg$FAILED && (i = peg$currPos, n = peg$parseLPAR(), n !== peg$FAILED ? ($ = peg$parseIdentifierList(), $ === peg$FAILED && ($ = null), $ !== peg$FAILED ? (F = peg$parseRPAR(), F !== peg$FAILED ? (peg$savedPos = i, n = peg$c39($), i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)));
								}
							}
						}
						for (; i !== peg$FAILED;) {
							if (p.push(i), i = peg$currPos, n = peg$parseLBRK(), n !== peg$FAILED) {
								for ($ = [], F = peg$parseTypeQualifier(); F !== peg$FAILED;) $.push(F), F = peg$parseTypeQualifier();
								$ !== peg$FAILED ? (F = peg$parseAssignmentExpression(), F === peg$FAILED && (F = null), F !== peg$FAILED ? (l = peg$parseRBRK(), l !== peg$FAILED ? (peg$savedPos = i, n = peg$c36($, F), i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
							} else peg$currPos = i, i = peg$FAILED;
							if (i === peg$FAILED) {
								if (i = peg$currPos, n = peg$parseLBRK(), n !== peg$FAILED) if ($ = peg$parseSTATIC(), $ !== peg$FAILED) {
									for (F = [], l = peg$parseTypeQualifier(); l !== peg$FAILED;) F.push(l), l = peg$parseTypeQualifier();
									F !== peg$FAILED ? (l = peg$parseAssignmentExpression(), l !== peg$FAILED ? (u = peg$parseRBRK(), u !== peg$FAILED ? (peg$savedPos = i, n = peg$c37(F, l), i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
								} else peg$currPos = i, i = peg$FAILED;
								else peg$currPos = i, i = peg$FAILED;
								if (i === peg$FAILED) {
									if (i = peg$currPos, n = peg$parseLBRK(), n !== peg$FAILED) {
										if ($ = [], F = peg$parseTypeQualifier(), F !== peg$FAILED) for (; F !== peg$FAILED;) $.push(F), F = peg$parseTypeQualifier();
										else $ = peg$FAILED;
										$ !== peg$FAILED ? (F = peg$parseSTATIC(), F !== peg$FAILED ? (l = peg$parseAssignmentExpression(), l !== peg$FAILED ? (u = peg$parseRBRK(), u !== peg$FAILED ? (peg$savedPos = i, n = peg$c37($, l), i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
									} else peg$currPos = i, i = peg$FAILED;
									if (i === peg$FAILED) {
										if (i = peg$currPos, n = peg$parseLBRK(), n !== peg$FAILED) {
											for ($ = [], F = peg$parseTypeQualifier(); F !== peg$FAILED;) $.push(F), F = peg$parseTypeQualifier();
											$ !== peg$FAILED ? (F = peg$parseSTAR(), F !== peg$FAILED ? (l = peg$parseRBRK(), l !== peg$FAILED ? (peg$savedPos = i, n = peg$c38($), i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
										} else peg$currPos = i, i = peg$FAILED;
										i === peg$FAILED && (i = peg$currPos, n = peg$parseLPAR(), n !== peg$FAILED ? ($ = peg$parseParameterTypeList(), $ !== peg$FAILED ? (F = peg$parseRPAR(), F !== peg$FAILED ? (peg$savedPos = i, n = peg$c33($), i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED), i === peg$FAILED && (i = peg$currPos, n = peg$parseLPAR(), n !== peg$FAILED ? ($ = peg$parseIdentifierList(), $ === peg$FAILED && ($ = null), $ !== peg$FAILED ? (F = peg$parseRPAR(), F !== peg$FAILED ? (peg$savedPos = i, n = peg$c39($), i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)));
									}
								}
							}
						}
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c34(r, p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parsePointer() {
					var e = [], r = peg$currPos, p = peg$parseSTAR(), i, n;
					if (p !== peg$FAILED) {
						for (i = [], n = peg$parseTypeQualifier(); n !== peg$FAILED;) i.push(n), n = peg$parseTypeQualifier();
						i !== peg$FAILED ? (peg$savedPos = r, p = peg$c26(i), r = p) : (peg$currPos = r, r = peg$FAILED);
					} else peg$currPos = r, r = peg$FAILED;
					if (r !== peg$FAILED) for (; r !== peg$FAILED;) if (e.push(r), r = peg$currPos, p = peg$parseSTAR(), p !== peg$FAILED) {
						for (i = [], n = peg$parseTypeQualifier(); n !== peg$FAILED;) i.push(n), n = peg$parseTypeQualifier();
						i !== peg$FAILED ? (peg$savedPos = r, p = peg$c26(i), r = p) : (peg$currPos = r, r = peg$FAILED);
					} else peg$currPos = r, r = peg$FAILED;
					else e = peg$FAILED;
					return e;
				}
				function peg$parseParameterTypeList() {
					var e = peg$currPos, r = peg$parseParameterList(), p, i, n;
					return r !== peg$FAILED ? (p = peg$currPos, i = peg$parseCOMMA(), i !== peg$FAILED ? (n = peg$parseELLIPSIS(), n !== peg$FAILED ? (i = [i, n], p = i) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED), p === peg$FAILED && (p = null), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c40(r, p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseParameterList() {
					var e = peg$currPos, r = peg$parseParameterDeclaration(), p, i, n, $;
					if (r === peg$FAILED && (r = null), r !== peg$FAILED) {
						for (p = [], i = peg$currPos, n = peg$parseCOMMA(), n !== peg$FAILED ? ($ = peg$parseParameterDeclaration(), $ !== peg$FAILED ? (peg$savedPos = i, n = peg$c26($), i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, n = peg$parseCOMMA(), n !== peg$FAILED ? ($ = peg$parseParameterDeclaration(), $ !== peg$FAILED ? (peg$savedPos = i, n = peg$c26($), i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c41(r, p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseParameterDeclaration() {
					var e = peg$currPos, r = peg$parseDeclarationSpecifiers(), p;
					return r !== peg$FAILED ? (p = peg$parseInitDeclarator(), p === peg$FAILED && (p = peg$parseAbstractDeclarator()), p === peg$FAILED && (p = null), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c42(r, p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseIdentifierList() {
					var e = peg$currPos, r = peg$parseIdentifier(), p, i, n, $;
					if (r !== peg$FAILED) {
						for (p = [], i = peg$currPos, n = peg$parseCOMMA(), n !== peg$FAILED ? ($ = peg$parseIdentifier(), $ !== peg$FAILED ? (peg$savedPos = i, n = peg$c28(r, $), i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, n = peg$parseCOMMA(), n !== peg$FAILED ? ($ = peg$parseIdentifier(), $ !== peg$FAILED ? (peg$savedPos = i, n = peg$c28(r, $), i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c29(r, p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseTypeName() {
					var e = peg$currPos, r = peg$parseSpecifierQualifierList(), p;
					return r !== peg$FAILED ? (p = peg$parseAbstractDeclarator(), p === peg$FAILED && (p = null), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c43(r, p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseAbstractDeclarator() {
					var e = peg$currPos, r = peg$parsePointer(), p;
					return r === peg$FAILED && (r = null), r !== peg$FAILED ? (p = peg$parseDirectAbstractDeclarator(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c35(r, p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e === peg$FAILED && (e = peg$currPos, r = peg$parsePointer(), r !== peg$FAILED && (peg$savedPos = e, r = peg$c44(r)), e = r), e;
				}
				function peg$parseDirectAbstractDeclarator() {
					var e = peg$currPos, r = peg$currPos, p = peg$parseLPAR(), i, n, $, F;
					if (p !== peg$FAILED ? (i = peg$parseAbstractDeclarator(), i !== peg$FAILED ? (n = peg$parseRPAR(), n !== peg$FAILED ? (p = [
						p,
						i,
						n
					], r = p) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED), r === peg$FAILED && (r = peg$currPos, p = peg$parseLBRK(), p !== peg$FAILED ? (i = peg$parseAssignmentExpression(), i === peg$FAILED && (i = peg$parseSTAR()), i === peg$FAILED && (i = null), i !== peg$FAILED ? (n = peg$parseRBRK(), n !== peg$FAILED ? (p = [
						p,
						i,
						n
					], r = p) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED), r === peg$FAILED && (r = peg$currPos, p = peg$parseLPAR(), p !== peg$FAILED ? (i = peg$parseParameterTypeList(), i === peg$FAILED && (i = null), i !== peg$FAILED ? (n = peg$parseRPAR(), n !== peg$FAILED ? (p = [
						p,
						i,
						n
					], r = p) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED))), r !== peg$FAILED) {
						for (p = [], i = peg$currPos, n = peg$parseLBRK(), n !== peg$FAILED ? ($ = peg$parseAssignmentExpression(), $ === peg$FAILED && ($ = peg$parseSTAR()), $ === peg$FAILED && ($ = null), $ !== peg$FAILED ? (F = peg$parseRBRK(), F !== peg$FAILED ? (n = [
							n,
							$,
							F
						], i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED), i === peg$FAILED && (i = peg$currPos, n = peg$parseLPAR(), n !== peg$FAILED ? ($ = peg$parseParameterTypeList(), $ === peg$FAILED && ($ = null), $ !== peg$FAILED ? (F = peg$parseRPAR(), F !== peg$FAILED ? (n = [
							n,
							$,
							F
						], i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)); i !== peg$FAILED;) p.push(i), i = peg$currPos, n = peg$parseLBRK(), n !== peg$FAILED ? ($ = peg$parseAssignmentExpression(), $ === peg$FAILED && ($ = peg$parseSTAR()), $ === peg$FAILED && ($ = null), $ !== peg$FAILED ? (F = peg$parseRBRK(), F !== peg$FAILED ? (n = [
							n,
							$,
							F
						], i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED), i === peg$FAILED && (i = peg$currPos, n = peg$parseLPAR(), n !== peg$FAILED ? ($ = peg$parseParameterTypeList(), $ === peg$FAILED && ($ = null), $ !== peg$FAILED ? (F = peg$parseRPAR(), F !== peg$FAILED ? (n = [
							n,
							$,
							F
						], i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED));
						p !== peg$FAILED ? (r = [r, p], e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseInitializer() {
					var e = peg$currPos, r = peg$parseAssignmentExpression(), p, i, n;
					return r !== peg$FAILED && (peg$savedPos = e, r = peg$c45(r)), e = r, e === peg$FAILED && (e = peg$currPos, r = peg$parseLWING(), r !== peg$FAILED ? (p = peg$parseInitializerList(), p !== peg$FAILED ? (i = peg$parseCOMMA(), i === peg$FAILED && (i = null), i !== peg$FAILED ? (n = peg$parseRWING(), n !== peg$FAILED ? (peg$savedPos = e, r = peg$c46(p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)), e;
				}
				function peg$parseInitializerList() {
					var e = peg$currPos, r = peg$parseInitializer(), p, i, n, $;
					if (r !== peg$FAILED) {
						for (p = [], i = peg$currPos, n = peg$parseCOMMA(), n !== peg$FAILED ? ($ = peg$parseInitializer(), $ !== peg$FAILED ? (peg$savedPos = i, n = peg$c26($), i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, n = peg$parseCOMMA(), n !== peg$FAILED ? ($ = peg$parseInitializer(), $ !== peg$FAILED ? (peg$savedPos = i, n = peg$c26($), i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c47(r, p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parsePrimaryExpression() {
					var e = peg$currPos, r = peg$parseIdentifier(), p, i;
					return r !== peg$FAILED && (peg$savedPos = e, r = peg$c48(r)), e = r, e === peg$FAILED && (e = peg$currPos, r = peg$parseConstant(), r !== peg$FAILED && (peg$savedPos = e, r = peg$c49(r)), e = r, e === peg$FAILED && (e = peg$currPos, r = peg$parseStringLiteral(), r !== peg$FAILED && (peg$savedPos = e, r = peg$c50(r)), e = r, e === peg$FAILED && (e = peg$currPos, r = peg$parseLPAR(), r !== peg$FAILED ? (p = peg$parseExpression(), p !== peg$FAILED ? (i = peg$parseRPAR(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c51(p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)))), e;
				}
				function peg$parsePostfixExpression() {
					var e = peg$currPos, r = peg$parsePrimaryExpression(), p, i, n, $, F;
					if (r !== peg$FAILED) {
						for (p = [], i = peg$currPos, n = peg$parseLBRK(), n !== peg$FAILED ? ($ = peg$parseExpression(), $ !== peg$FAILED ? (F = peg$parseRBRK(), F !== peg$FAILED ? (peg$savedPos = i, n = peg$c52(r, $), i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED), i === peg$FAILED && (i = peg$currPos, n = peg$parseLPAR(), n !== peg$FAILED ? ($ = peg$parseArgumentExpressionList(), $ === peg$FAILED && ($ = null), $ !== peg$FAILED ? (F = peg$parseRPAR(), F !== peg$FAILED ? (peg$savedPos = i, n = peg$c53(r, $), i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED), i === peg$FAILED && (i = peg$currPos, n = peg$parseDOT(), n !== peg$FAILED ? ($ = peg$parseIdentifier(), $ !== peg$FAILED ? (peg$savedPos = i, n = peg$c54(r, $), i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED), i === peg$FAILED && (i = peg$currPos, n = peg$parsePTR(), n !== peg$FAILED ? ($ = peg$parseIdentifier(), $ !== peg$FAILED ? (peg$savedPos = i, n = peg$c55(r, $), i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED), i === peg$FAILED && (i = peg$currPos, n = peg$parseINC(), n !== peg$FAILED && (peg$savedPos = i, n = peg$c56(r, n)), i = n, i === peg$FAILED && (i = peg$currPos, n = peg$parseDEC(), n !== peg$FAILED && (peg$savedPos = i, n = peg$c57(r, n)), i = n))))); i !== peg$FAILED;) p.push(i), i = peg$currPos, n = peg$parseLBRK(), n !== peg$FAILED ? ($ = peg$parseExpression(), $ !== peg$FAILED ? (F = peg$parseRBRK(), F !== peg$FAILED ? (peg$savedPos = i, n = peg$c52(r, $), i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED), i === peg$FAILED && (i = peg$currPos, n = peg$parseLPAR(), n !== peg$FAILED ? ($ = peg$parseArgumentExpressionList(), $ === peg$FAILED && ($ = null), $ !== peg$FAILED ? (F = peg$parseRPAR(), F !== peg$FAILED ? (peg$savedPos = i, n = peg$c53(r, $), i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED), i === peg$FAILED && (i = peg$currPos, n = peg$parseDOT(), n !== peg$FAILED ? ($ = peg$parseIdentifier(), $ !== peg$FAILED ? (peg$savedPos = i, n = peg$c54(r, $), i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED), i === peg$FAILED && (i = peg$currPos, n = peg$parsePTR(), n !== peg$FAILED ? ($ = peg$parseIdentifier(), $ !== peg$FAILED ? (peg$savedPos = i, n = peg$c55(r, $), i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED), i === peg$FAILED && (i = peg$currPos, n = peg$parseINC(), n !== peg$FAILED && (peg$savedPos = i, n = peg$c56(r, n)), i = n, i === peg$FAILED && (i = peg$currPos, n = peg$parseDEC(), n !== peg$FAILED && (peg$savedPos = i, n = peg$c57(r, n)), i = n)))));
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c58(r, p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseArgumentExpressionList() {
					var e = peg$currPos, r = peg$parseAssignmentExpression(), p, i, n, $;
					if (r !== peg$FAILED) {
						for (p = [], i = peg$currPos, n = peg$parseCOMMA(), n !== peg$FAILED ? ($ = peg$parseAssignmentExpression(), $ !== peg$FAILED ? (n = [n, $], i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, n = peg$parseCOMMA(), n !== peg$FAILED ? ($ = peg$parseAssignmentExpression(), $ !== peg$FAILED ? (n = [n, $], i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c59(r, p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseUnaryExpression() {
					var e = peg$parsePostfixExpression(), r, p, i, n, $;
					return e === peg$FAILED && (e = peg$currPos, r = peg$parseINC(), r !== peg$FAILED ? (p = peg$parseUnaryExpression(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c60(p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e === peg$FAILED && (e = peg$currPos, r = peg$parseDEC(), r !== peg$FAILED ? (p = peg$parseUnaryExpression(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c61(p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e === peg$FAILED && (e = peg$currPos, r = peg$parseUnaryOperator(), r !== peg$FAILED ? (p = peg$parseCastExpression(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c62(r, p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e === peg$FAILED && (e = peg$currPos, r = peg$parseSIZEOF(), r !== peg$FAILED ? (p = peg$currPos, i = peg$parseUnaryExpression(), i !== peg$FAILED && (peg$savedPos = p, i = peg$c63(i)), p = i, p === peg$FAILED && (p = peg$currPos, i = peg$parseLPAR(), i !== peg$FAILED ? (n = peg$parseTypeName(), n !== peg$FAILED ? ($ = peg$parseRPAR(), $ !== peg$FAILED ? (peg$savedPos = p, i = peg$c64(n), p = i) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED)), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED))))), e;
				}
				function peg$parseUnaryOperator() {
					var e = peg$parseAND();
					return e === peg$FAILED && (e = peg$parseSTAR(), e === peg$FAILED && (e = peg$parsePLUS(), e === peg$FAILED && (e = peg$parseMINUS(), e === peg$FAILED && (e = peg$parseTILDA(), e === peg$FAILED && (e = peg$parseBANG()))))), e;
				}
				function peg$parseCastExpression() {
					var e = peg$parseUnaryExpression(), r, p, i, n;
					return e === peg$FAILED && (e = peg$currPos, r = peg$currPos, p = peg$parseLPAR(), p !== peg$FAILED ? (i = peg$parseTypeName(), i !== peg$FAILED ? (n = peg$parseRPAR(), n !== peg$FAILED ? (p = [
						p,
						i,
						n
					], r = p) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED), r !== peg$FAILED ? (p = peg$parseCastExpression(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c65(r, p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)), e;
				}
				function peg$parseMultiplicativeExpression() {
					var e = peg$currPos, r = peg$parseCastExpression(), p, i, n, $;
					if (r !== peg$FAILED) {
						for (p = [], i = peg$currPos, n = peg$parseSTAR(), n === peg$FAILED && (n = peg$parseDIV(), n === peg$FAILED && (n = peg$parseMOD())), n !== peg$FAILED ? ($ = peg$parseCastExpression(), $ !== peg$FAILED ? (n = [n, $], i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, n = peg$parseSTAR(), n === peg$FAILED && (n = peg$parseDIV(), n === peg$FAILED && (n = peg$parseMOD())), n !== peg$FAILED ? ($ = peg$parseCastExpression(), $ !== peg$FAILED ? (n = [n, $], i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c66(r, p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseAdditiveExpression() {
					var e = peg$currPos, r = peg$parseMultiplicativeExpression(), p, i, n, $;
					if (r !== peg$FAILED) {
						for (p = [], i = peg$currPos, n = peg$parsePLUS(), n === peg$FAILED && (n = peg$parseMINUS()), n !== peg$FAILED ? ($ = peg$parseMultiplicativeExpression(), $ !== peg$FAILED ? (n = [n, $], i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, n = peg$parsePLUS(), n === peg$FAILED && (n = peg$parseMINUS()), n !== peg$FAILED ? ($ = peg$parseMultiplicativeExpression(), $ !== peg$FAILED ? (n = [n, $], i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c66(r, p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseShiftExpression() {
					var e = peg$currPos, r = peg$parseAdditiveExpression(), p, i, n, $;
					if (r !== peg$FAILED) {
						for (p = [], i = peg$currPos, n = peg$parseLEFT(), n === peg$FAILED && (n = peg$parseRIGHT()), n !== peg$FAILED ? ($ = peg$parseAdditiveExpression(), $ !== peg$FAILED ? (n = [n, $], i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, n = peg$parseLEFT(), n === peg$FAILED && (n = peg$parseRIGHT()), n !== peg$FAILED ? ($ = peg$parseAdditiveExpression(), $ !== peg$FAILED ? (n = [n, $], i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c66(r, p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseRelationalExpression() {
					var e = peg$currPos, r = peg$parseShiftExpression(), p, i, n, $;
					if (r !== peg$FAILED) {
						for (p = [], i = peg$currPos, n = peg$parseLE(), n === peg$FAILED && (n = peg$parseGE(), n === peg$FAILED && (n = peg$parseLT(), n === peg$FAILED && (n = peg$parseGT()))), n !== peg$FAILED ? ($ = peg$parseShiftExpression(), $ !== peg$FAILED ? (n = [n, $], i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, n = peg$parseLE(), n === peg$FAILED && (n = peg$parseGE(), n === peg$FAILED && (n = peg$parseLT(), n === peg$FAILED && (n = peg$parseGT()))), n !== peg$FAILED ? ($ = peg$parseShiftExpression(), $ !== peg$FAILED ? (n = [n, $], i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c66(r, p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseEqualityExpression() {
					var e = peg$currPos, r = peg$parseRelationalExpression(), p, i, n, $;
					if (r !== peg$FAILED) {
						for (p = [], i = peg$currPos, n = peg$parseEQUEQU(), n === peg$FAILED && (n = peg$parseBANGEQU()), n !== peg$FAILED ? ($ = peg$parseRelationalExpression(), $ !== peg$FAILED ? (n = [n, $], i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, n = peg$parseEQUEQU(), n === peg$FAILED && (n = peg$parseBANGEQU()), n !== peg$FAILED ? ($ = peg$parseRelationalExpression(), $ !== peg$FAILED ? (n = [n, $], i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c66(r, p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseANDExpression() {
					var e = peg$currPos, r = peg$parseEqualityExpression(), p, i, n, $;
					if (r !== peg$FAILED) {
						for (p = [], i = peg$currPos, n = peg$parseAND(), n !== peg$FAILED ? ($ = peg$parseEqualityExpression(), $ !== peg$FAILED ? (n = [n, $], i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, n = peg$parseAND(), n !== peg$FAILED ? ($ = peg$parseEqualityExpression(), $ !== peg$FAILED ? (n = [n, $], i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c66(r, p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseExclusiveORExpression() {
					var e = peg$currPos, r = peg$parseANDExpression(), p, i, n, $;
					if (r !== peg$FAILED) {
						for (p = [], i = peg$currPos, n = peg$parseHAT(), n !== peg$FAILED ? ($ = peg$parseANDExpression(), $ !== peg$FAILED ? (n = [n, $], i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, n = peg$parseHAT(), n !== peg$FAILED ? ($ = peg$parseANDExpression(), $ !== peg$FAILED ? (n = [n, $], i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c66(r, p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseInclusiveORExpression() {
					var e = peg$currPos, r = peg$parseExclusiveORExpression(), p, i, n, $;
					if (r !== peg$FAILED) {
						for (p = [], i = peg$currPos, n = peg$parseOR(), n !== peg$FAILED ? ($ = peg$parseExclusiveORExpression(), $ !== peg$FAILED ? (n = [n, $], i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, n = peg$parseOR(), n !== peg$FAILED ? ($ = peg$parseExclusiveORExpression(), $ !== peg$FAILED ? (n = [n, $], i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c66(r, p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseLogicalANDExpression() {
					var e = peg$currPos, r = peg$parseInclusiveORExpression(), p, i, n, $;
					if (r !== peg$FAILED) {
						for (p = [], i = peg$currPos, n = peg$parseANDAND(), n !== peg$FAILED ? ($ = peg$parseInclusiveORExpression(), $ !== peg$FAILED ? (n = [n, $], i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, n = peg$parseANDAND(), n !== peg$FAILED ? ($ = peg$parseInclusiveORExpression(), $ !== peg$FAILED ? (n = [n, $], i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c66(r, p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseLogicalORExpression() {
					var e = peg$currPos, r = peg$parseLogicalANDExpression(), p, i, n, $;
					if (r !== peg$FAILED) {
						for (p = [], i = peg$currPos, n = peg$parseOROR(), n !== peg$FAILED ? ($ = peg$parseLogicalANDExpression(), $ !== peg$FAILED ? (n = [n, $], i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, n = peg$parseOROR(), n !== peg$FAILED ? ($ = peg$parseLogicalANDExpression(), $ !== peg$FAILED ? (n = [n, $], i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c66(r, p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseConditionalExpression() {
					var e = peg$currPos, r = peg$parseLogicalORExpression(), p, i, n, $, F, l;
					if (r !== peg$FAILED) {
						for (p = [], i = peg$currPos, n = peg$parseQUERY(), n !== peg$FAILED ? ($ = peg$parseExpression(), $ !== peg$FAILED ? (F = peg$parseCOLON(), F !== peg$FAILED ? (l = peg$parseLogicalORExpression(), l !== peg$FAILED ? (n = [
							n,
							$,
							F,
							l
						], i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, n = peg$parseQUERY(), n !== peg$FAILED ? ($ = peg$parseExpression(), $ !== peg$FAILED ? (F = peg$parseCOLON(), F !== peg$FAILED ? (l = peg$parseLogicalORExpression(), l !== peg$FAILED ? (n = [
							n,
							$,
							F,
							l
						], i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c67(r, p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseAssignmentExpression() {
					var e = peg$currPos, r = peg$parseUnaryExpression(), p, i;
					return r !== peg$FAILED ? (p = peg$parseAssignmentOperator(), p !== peg$FAILED ? (i = peg$parseAssignmentExpression(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c68(r, p, i), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e === peg$FAILED && (e = peg$parseConditionalExpression()), e;
				}
				function peg$parseAssignmentOperator() {
					var e = peg$parseEQU();
					return e === peg$FAILED && (e = peg$parseSTAREQU(), e === peg$FAILED && (e = peg$parseDIVEQU(), e === peg$FAILED && (e = peg$parseMODEQU(), e === peg$FAILED && (e = peg$parsePLUSEQU(), e === peg$FAILED && (e = peg$parseMINUSEQU(), e === peg$FAILED && (e = peg$parseLEFTEQU(), e === peg$FAILED && (e = peg$parseRIGHTEQU(), e === peg$FAILED && (e = peg$parseANDEQU(), e === peg$FAILED && (e = peg$parseHATEQU(), e === peg$FAILED && (e = peg$parseOREQU())))))))))), e;
				}
				function peg$parseExpression() {
					var e = peg$currPos, r = peg$parseAssignmentExpression(), p, i, n, $;
					if (r !== peg$FAILED) {
						for (p = [], i = peg$currPos, n = peg$parseCOMMA(), n !== peg$FAILED ? ($ = peg$parseAssignmentExpression(), $ !== peg$FAILED ? (n = [n, $], i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, n = peg$parseCOMMA(), n !== peg$FAILED ? ($ = peg$parseAssignmentExpression(), $ !== peg$FAILED ? (n = [n, $], i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c66(r, p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseSpacing() {
					var e = peg$currPos, r = [], p = peg$parseWhiteSpace();
					for (p === peg$FAILED && (p = peg$parseLongComment(), p === peg$FAILED && (p = peg$parseLineComment())); p !== peg$FAILED;) r.push(p), p = peg$parseWhiteSpace(), p === peg$FAILED && (p = peg$parseLongComment(), p === peg$FAILED && (p = peg$parseLineComment()));
					return r !== peg$FAILED && (peg$savedPos = e, r = peg$c69(r)), e = r, e;
				}
				function peg$parseWhiteSpace() {
					var e = peg$currPos, r;
					return peg$c70.test(input.charAt(peg$currPos)) ? (r = input.charAt(peg$currPos), peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c71)), r !== peg$FAILED && (peg$savedPos = e, r = peg$c26(r)), e = r, e;
				}
				function peg$parseLongComment() {
					var e = peg$currPos, r, p, i, n, $;
					if (input.substr(peg$currPos, 2) === peg$c72 ? (r = peg$c72, peg$currPos += 2) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c73)), r !== peg$FAILED) {
						for (p = [], i = peg$currPos, n = peg$currPos, peg$silentFails++, input.substr(peg$currPos, 2) === peg$c74 ? ($ = peg$c74, peg$currPos += 2) : ($ = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c75)), peg$silentFails--, $ === peg$FAILED ? n = void 0 : (peg$currPos = n, n = peg$FAILED), n !== peg$FAILED ? ($ = peg$parse_(), $ !== peg$FAILED ? (n = [n, $], i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, n = peg$currPos, peg$silentFails++, input.substr(peg$currPos, 2) === peg$c74 ? ($ = peg$c74, peg$currPos += 2) : ($ = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c75)), peg$silentFails--, $ === peg$FAILED ? n = void 0 : (peg$currPos = n, n = peg$FAILED), n !== peg$FAILED ? ($ = peg$parse_(), $ !== peg$FAILED ? (n = [n, $], i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						p !== peg$FAILED ? (input.substr(peg$currPos, 2) === peg$c74 ? (i = peg$c74, peg$currPos += 2) : (i = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c75)), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c76(p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseLineComment() {
					var e = peg$currPos, r, p, i, n, $;
					if (input.substr(peg$currPos, 2) === peg$c77 ? (r = peg$c77, peg$currPos += 2) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c78)), r !== peg$FAILED) {
						for (p = [], i = peg$currPos, n = peg$currPos, peg$silentFails++, input.charCodeAt(peg$currPos) === 10 ? ($ = peg$c79, peg$currPos++) : ($ = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c80)), peg$silentFails--, $ === peg$FAILED ? n = void 0 : (peg$currPos = n, n = peg$FAILED), n !== peg$FAILED ? ($ = peg$parse_(), $ !== peg$FAILED ? (n = [n, $], i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, n = peg$currPos, peg$silentFails++, input.charCodeAt(peg$currPos) === 10 ? ($ = peg$c79, peg$currPos++) : ($ = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c80)), peg$silentFails--, $ === peg$FAILED ? n = void 0 : (peg$currPos = n, n = peg$FAILED), n !== peg$FAILED ? ($ = peg$parse_(), $ !== peg$FAILED ? (n = [n, $], i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c76(p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseAUTO() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 4) === peg$c81 ? (r = peg$c81, peg$currPos += 4) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c82)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseBREAK() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 5) === peg$c83 ? (r = peg$c83, peg$currPos += 5) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c84)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseCASE() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 4) === peg$c85 ? (r = peg$c85, peg$currPos += 4) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c86)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseCHAR() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 4) === peg$c87 ? (r = peg$c87, peg$currPos += 4) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c88)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseCONST() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 5) === peg$c89 ? (r = peg$c89, peg$currPos += 5) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c90)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseCONTINUE() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 8) === peg$c91 ? (r = peg$c91, peg$currPos += 8) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c92)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseDEFAULT() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 7) === peg$c93 ? (r = peg$c93, peg$currPos += 7) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c94)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseDOUBLE() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 6) === peg$c95 ? (r = peg$c95, peg$currPos += 6) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c96)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseDO() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 2) === peg$c97 ? (r = peg$c97, peg$currPos += 2) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c98)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseELSE() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 4) === peg$c99 ? (r = peg$c99, peg$currPos += 4) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c100)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseENUM() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 4) === peg$c101 ? (r = peg$c101, peg$currPos += 4) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c102)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseEXTERN() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 6) === peg$c103 ? (r = peg$c103, peg$currPos += 6) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c104)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseFLOAT() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 5) === peg$c105 ? (r = peg$c105, peg$currPos += 5) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c106)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseFOR() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 3) === peg$c107 ? (r = peg$c107, peg$currPos += 3) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c108)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseGOTO() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 4) === peg$c109 ? (r = peg$c109, peg$currPos += 4) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c110)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseIF() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 2) === peg$c111 ? (r = peg$c111, peg$currPos += 2) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c112)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseINT() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 3) === peg$c113 ? (r = peg$c113, peg$currPos += 3) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c114)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseINLINE() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 6) === peg$c115 ? (r = peg$c115, peg$currPos += 6) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c116)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseLONG() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 4) === peg$c117 ? (r = peg$c117, peg$currPos += 4) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c118)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseREGISTER() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 8) === peg$c119 ? (r = peg$c119, peg$currPos += 8) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c120)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseRESTRICT() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 8) === peg$c121 ? (r = peg$c121, peg$currPos += 8) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c122)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseRETURN() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 6) === peg$c123 ? (r = peg$c123, peg$currPos += 6) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c124)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseSHORT() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 5) === peg$c125 ? (r = peg$c125, peg$currPos += 5) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c126)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseSIGNED() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 6) === peg$c127 ? (r = peg$c127, peg$currPos += 6) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c128)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseSIZEOF() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 6) === peg$c129 ? (r = peg$c129, peg$currPos += 6) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c130)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseSTATIC() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 6) === peg$c131 ? (r = peg$c131, peg$currPos += 6) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c132)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseSTRUCT() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 6) === peg$c133 ? (r = peg$c133, peg$currPos += 6) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c134)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseSWITCH() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 6) === peg$c135 ? (r = peg$c135, peg$currPos += 6) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c136)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseTYPEDEF() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 7) === peg$c137 ? (r = peg$c137, peg$currPos += 7) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c138)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseUNION() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 5) === peg$c139 ? (r = peg$c139, peg$currPos += 5) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c140)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseUNSIGNED() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 8) === peg$c141 ? (r = peg$c141, peg$currPos += 8) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c142)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseVOID() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 4) === peg$c143 ? (r = peg$c143, peg$currPos += 4) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c144)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseVOLATILE() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 8) === peg$c145 ? (r = peg$c145, peg$currPos += 8) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c146)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseWHILE() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 5) === peg$c147 ? (r = peg$c147, peg$currPos += 5) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c148)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseBOOL() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 5) === peg$c149 ? (r = peg$c149, peg$currPos += 5) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c150)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseCOMPLEX() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 8) === peg$c151 ? (r = peg$c151, peg$currPos += 8) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c152)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseSTDCALL() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 8) === peg$c153 ? (r = peg$c153, peg$currPos += 8) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c154)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseDECLSPEC() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 10) === peg$c155 ? (r = peg$c155, peg$currPos += 10) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c156)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseATTRIBUTE() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 13) === peg$c157 ? (r = peg$c157, peg$currPos += 13) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c158)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseNAMESPACE() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 9) === peg$c159 ? (r = peg$c159, peg$currPos += 9) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c160)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseUSING() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 5) === peg$c161 ? (r = peg$c161, peg$currPos += 5) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c162)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseTRUE() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 4) === peg$c163 ? (r = peg$c163, peg$currPos += 4) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c164)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseFALSE() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 5) === peg$c165 ? (r = peg$c165, peg$currPos += 5) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c166)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseKeyword() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 4) === peg$c81 ? (r = peg$c81, peg$currPos += 4) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c82)), r === peg$FAILED && (input.substr(peg$currPos, 5) === peg$c83 ? (r = peg$c83, peg$currPos += 5) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c84)), r === peg$FAILED && (input.substr(peg$currPos, 4) === peg$c85 ? (r = peg$c85, peg$currPos += 4) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c86)), r === peg$FAILED && (input.substr(peg$currPos, 4) === peg$c87 ? (r = peg$c87, peg$currPos += 4) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c88)), r === peg$FAILED && (input.substr(peg$currPos, 5) === peg$c89 ? (r = peg$c89, peg$currPos += 5) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c90)), r === peg$FAILED && (input.substr(peg$currPos, 8) === peg$c91 ? (r = peg$c91, peg$currPos += 8) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c92)), r === peg$FAILED && (input.substr(peg$currPos, 7) === peg$c93 ? (r = peg$c93, peg$currPos += 7) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c94)), r === peg$FAILED && (input.substr(peg$currPos, 6) === peg$c95 ? (r = peg$c95, peg$currPos += 6) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c96)), r === peg$FAILED && (input.substr(peg$currPos, 2) === peg$c97 ? (r = peg$c97, peg$currPos += 2) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c98)), r === peg$FAILED && (input.substr(peg$currPos, 4) === peg$c99 ? (r = peg$c99, peg$currPos += 4) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c100)), r === peg$FAILED && (input.substr(peg$currPos, 4) === peg$c101 ? (r = peg$c101, peg$currPos += 4) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c102)), r === peg$FAILED && (input.substr(peg$currPos, 6) === peg$c103 ? (r = peg$c103, peg$currPos += 6) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c104)), r === peg$FAILED && (input.substr(peg$currPos, 5) === peg$c105 ? (r = peg$c105, peg$currPos += 5) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c106)), r === peg$FAILED && (input.substr(peg$currPos, 3) === peg$c107 ? (r = peg$c107, peg$currPos += 3) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c108)), r === peg$FAILED && (input.substr(peg$currPos, 4) === peg$c109 ? (r = peg$c109, peg$currPos += 4) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c110)), r === peg$FAILED && (input.substr(peg$currPos, 2) === peg$c111 ? (r = peg$c111, peg$currPos += 2) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c112)), r === peg$FAILED && (input.substr(peg$currPos, 3) === peg$c113 ? (r = peg$c113, peg$currPos += 3) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c114)), r === peg$FAILED && (input.substr(peg$currPos, 6) === peg$c115 ? (r = peg$c115, peg$currPos += 6) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c116)), r === peg$FAILED && (input.substr(peg$currPos, 4) === peg$c117 ? (r = peg$c117, peg$currPos += 4) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c118)), r === peg$FAILED && (input.substr(peg$currPos, 8) === peg$c119 ? (r = peg$c119, peg$currPos += 8) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c120)), r === peg$FAILED && (input.substr(peg$currPos, 8) === peg$c121 ? (r = peg$c121, peg$currPos += 8) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c122)), r === peg$FAILED && (input.substr(peg$currPos, 6) === peg$c123 ? (r = peg$c123, peg$currPos += 6) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c124)), r === peg$FAILED && (input.substr(peg$currPos, 5) === peg$c125 ? (r = peg$c125, peg$currPos += 5) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c126)), r === peg$FAILED && (input.substr(peg$currPos, 6) === peg$c127 ? (r = peg$c127, peg$currPos += 6) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c128)), r === peg$FAILED && (input.substr(peg$currPos, 6) === peg$c129 ? (r = peg$c129, peg$currPos += 6) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c130)), r === peg$FAILED && (input.substr(peg$currPos, 6) === peg$c131 ? (r = peg$c131, peg$currPos += 6) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c132)), r === peg$FAILED && (input.substr(peg$currPos, 6) === peg$c133 ? (r = peg$c133, peg$currPos += 6) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c134)), r === peg$FAILED && (input.substr(peg$currPos, 6) === peg$c135 ? (r = peg$c135, peg$currPos += 6) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c136)), r === peg$FAILED && (input.substr(peg$currPos, 7) === peg$c137 ? (r = peg$c137, peg$currPos += 7) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c138)), r === peg$FAILED && (input.substr(peg$currPos, 5) === peg$c139 ? (r = peg$c139, peg$currPos += 5) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c140)), r === peg$FAILED && (input.substr(peg$currPos, 8) === peg$c141 ? (r = peg$c141, peg$currPos += 8) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c142)), r === peg$FAILED && (input.substr(peg$currPos, 4) === peg$c143 ? (r = peg$c143, peg$currPos += 4) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c144)), r === peg$FAILED && (input.substr(peg$currPos, 8) === peg$c145 ? (r = peg$c145, peg$currPos += 8) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c146)), r === peg$FAILED && (input.substr(peg$currPos, 5) === peg$c147 ? (r = peg$c147, peg$currPos += 5) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c148)), r === peg$FAILED && (input.substr(peg$currPos, 5) === peg$c149 ? (r = peg$c149, peg$currPos += 5) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c150)), r === peg$FAILED && (input.substr(peg$currPos, 8) === peg$c151 ? (r = peg$c151, peg$currPos += 8) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c152)), r === peg$FAILED && (input.substr(peg$currPos, 10) === peg$c167 ? (r = peg$c167, peg$currPos += 10) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c168)), r === peg$FAILED && (input.substr(peg$currPos, 8) === peg$c153 ? (r = peg$c153, peg$currPos += 8) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c154)), r === peg$FAILED && (input.substr(peg$currPos, 10) === peg$c155 ? (r = peg$c155, peg$currPos += 10) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c156)), r === peg$FAILED && (input.substr(peg$currPos, 13) === peg$c157 ? (r = peg$c157, peg$currPos += 13) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c158)), r === peg$FAILED && (input.substr(peg$currPos, 9) === peg$c159 ? (r = peg$c159, peg$currPos += 9) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c160)), r === peg$FAILED && (input.substr(peg$currPos, 5) === peg$c161 ? (r = peg$c161, peg$currPos += 5) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c162)), r === peg$FAILED && (input.substr(peg$currPos, 4) === peg$c163 ? (r = peg$c163, peg$currPos += 4) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c164)), r === peg$FAILED && (input.substr(peg$currPos, 5) === peg$c165 ? (r = peg$c165, peg$currPos += 5) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c166))))))))))))))))))))))))))))))))))))))))))))), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (r = [r, p], e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseScopedIdentifier() {
					var e = peg$currPos, r = peg$parseSCOPEOP(), p, i, n, $;
					if (r === peg$FAILED && (r = null), r !== peg$FAILED) {
						for (p = [], i = peg$currPos, n = peg$parseIdentifier(), n !== peg$FAILED ? ($ = peg$parseSCOPEOP(), $ !== peg$FAILED ? (peg$savedPos = i, n = peg$c26(n), i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, n = peg$parseIdentifier(), n !== peg$FAILED ? ($ = peg$parseSCOPEOP(), $ !== peg$FAILED ? (peg$savedPos = i, n = peg$c26(n), i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						p !== peg$FAILED ? (i = peg$parseIdentifier(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c169(r, p, i), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseIdentifier() {
					var e = peg$currPos, r = peg$currPos, p, i, n;
					if (peg$silentFails++, p = peg$parseKeyword(), peg$silentFails--, p === peg$FAILED ? r = void 0 : (peg$currPos = r, r = peg$FAILED), r !== peg$FAILED) if (p = peg$parseIdNondigit(), p !== peg$FAILED) {
						for (i = [], n = peg$parseIdChar(); n !== peg$FAILED;) i.push(n), n = peg$parseIdChar();
						i !== peg$FAILED ? (n = peg$parseSpacing(), n !== peg$FAILED ? (peg$savedPos = e, r = peg$c170(p, i), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseIdNondigit() {
					var e;
					return peg$c171.test(input.charAt(peg$currPos)) ? (e = input.charAt(peg$currPos), peg$currPos++) : (e = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c172)), e === peg$FAILED && (peg$c173.test(input.charAt(peg$currPos)) ? (e = input.charAt(peg$currPos), peg$currPos++) : (e = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c174)), e === peg$FAILED && (peg$c175.test(input.charAt(peg$currPos)) ? (e = input.charAt(peg$currPos), peg$currPos++) : (e = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c176)), e === peg$FAILED && (e = peg$parseUniversalCharacter()))), e;
				}
				function peg$parseIdChar() {
					var e;
					return peg$c171.test(input.charAt(peg$currPos)) ? (e = input.charAt(peg$currPos), peg$currPos++) : (e = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c172)), e === peg$FAILED && (peg$c173.test(input.charAt(peg$currPos)) ? (e = input.charAt(peg$currPos), peg$currPos++) : (e = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c174)), e === peg$FAILED && (peg$c177.test(input.charAt(peg$currPos)) ? (e = input.charAt(peg$currPos), peg$currPos++) : (e = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c178)), e === peg$FAILED && (peg$c175.test(input.charAt(peg$currPos)) ? (e = input.charAt(peg$currPos), peg$currPos++) : (e = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c176)), e === peg$FAILED && (e = peg$parseUniversalCharacter())))), e;
				}
				function peg$parseUniversalCharacter() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 2) === peg$c179 ? (r = peg$c179, peg$currPos += 2) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c180)), r !== peg$FAILED ? (p = peg$parseHexQuad(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c181(p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e === peg$FAILED && (e = peg$currPos, input.substr(peg$currPos, 2) === peg$c182 ? (r = peg$c182, peg$currPos += 2) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c183)), r !== peg$FAILED ? (p = peg$parseHexQuad(), p !== peg$FAILED ? (i = peg$parseHexQuad(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c184(p, i), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)), e;
				}
				function peg$parseHexQuad() {
					var e = peg$currPos, r = peg$parseHexDigit(), p, i, n;
					return r !== peg$FAILED ? (p = peg$parseHexDigit(), p !== peg$FAILED ? (i = peg$parseHexDigit(), i !== peg$FAILED ? (n = peg$parseHexDigit(), n !== peg$FAILED ? (r = [
						r,
						p,
						i,
						n
					], e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseConstant() {
					var e = peg$currPos, r = peg$parseFloatConstant();
					return r === peg$FAILED && (r = peg$parseIntegerConstant(), r === peg$FAILED && (r = peg$parseEnumerationConstant(), r === peg$FAILED && (r = peg$parseCharacterConstant(), r === peg$FAILED && (r = peg$parseBooleanConstant())))), r !== peg$FAILED && (peg$savedPos = e, r = peg$c26(r)), e = r, e;
				}
				function peg$parseBooleanConstant() {
					var e = peg$currPos, r = peg$parseTRUE();
					return r === peg$FAILED && (r = peg$parseFALSE()), r !== peg$FAILED && (peg$savedPos = e, r = peg$c185(r)), e = r, e;
				}
				function peg$parseIntegerConstant() {
					var e = peg$currPos, r = peg$parseBinaryConstant(), p, i;
					return r === peg$FAILED && (r = peg$parseDecimalConstant(), r === peg$FAILED && (r = peg$parseHexConstant(), r === peg$FAILED && (r = peg$parseOctalConstant()))), r !== peg$FAILED ? (p = peg$parseIntegerSuffix(), p === peg$FAILED && (p = null), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseDecimalConstant() {
					var e = peg$currPos, r, p, i;
					if (peg$c186.test(input.charAt(peg$currPos)) ? (r = input.charAt(peg$currPos), peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c187)), r !== peg$FAILED) {
						for (p = [], peg$c177.test(input.charAt(peg$currPos)) ? (i = input.charAt(peg$currPos), peg$currPos++) : (i = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c178)); i !== peg$FAILED;) p.push(i), peg$c177.test(input.charAt(peg$currPos)) ? (i = input.charAt(peg$currPos), peg$currPos++) : (i = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c178));
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c188(r, p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseOctalConstant() {
					var e = peg$currPos, r, p, i;
					if (input.charCodeAt(peg$currPos) === 48 ? (r = peg$c189, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c190)), r !== peg$FAILED) {
						for (p = [], peg$c191.test(input.charAt(peg$currPos)) ? (i = input.charAt(peg$currPos), peg$currPos++) : (i = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c192)); i !== peg$FAILED;) p.push(i), peg$c191.test(input.charAt(peg$currPos)) ? (i = input.charAt(peg$currPos), peg$currPos++) : (i = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c192));
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c193(p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseHexConstant() {
					var e = peg$currPos, r = peg$parseHexPrefix(), p, i;
					if (r !== peg$FAILED) {
						if (p = [], i = peg$parseHexDigit(), i !== peg$FAILED) for (; i !== peg$FAILED;) p.push(i), i = peg$parseHexDigit();
						else p = peg$FAILED;
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c194(p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseHexPrefix() {
					var e;
					return input.substr(peg$currPos, 2) === peg$c195 ? (e = peg$c195, peg$currPos += 2) : (e = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c196)), e === peg$FAILED && (input.substr(peg$currPos, 2) === peg$c197 ? (e = peg$c197, peg$currPos += 2) : (e = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c198))), e;
				}
				function peg$parseHexDigit() {
					var e;
					return peg$c199.test(input.charAt(peg$currPos)) ? (e = input.charAt(peg$currPos), peg$currPos++) : (e = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c200)), e === peg$FAILED && (peg$c201.test(input.charAt(peg$currPos)) ? (e = input.charAt(peg$currPos), peg$currPos++) : (e = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c202)), e === peg$FAILED && (peg$c177.test(input.charAt(peg$currPos)) ? (e = input.charAt(peg$currPos), peg$currPos++) : (e = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c178)))), e;
				}
				function peg$parseBinaryPrefix() {
					var e;
					return input.substr(peg$currPos, 2) === peg$c203 ? (e = peg$c203, peg$currPos += 2) : (e = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c204)), e;
				}
				function peg$parseBinaryDigit() {
					var e;
					return peg$c205.test(input.charAt(peg$currPos)) ? (e = input.charAt(peg$currPos), peg$currPos++) : (e = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c206)), e;
				}
				function peg$parseBinaryConstant() {
					var e = peg$currPos, r = peg$parseBinaryPrefix(), p, i;
					if (r !== peg$FAILED) {
						if (p = [], i = peg$parseBinaryDigit(), i !== peg$FAILED) for (; i !== peg$FAILED;) p.push(i), i = peg$parseBinaryDigit();
						else p = peg$FAILED;
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c207(p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseIntegerSuffix() {
					var e = peg$currPos, r, p;
					return peg$c208.test(input.charAt(peg$currPos)) ? (r = input.charAt(peg$currPos), peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c209)), r !== peg$FAILED ? (p = peg$parseLsuffix(), p === peg$FAILED && (p = null), p !== peg$FAILED ? (r = [r, p], e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e === peg$FAILED && (e = peg$currPos, r = peg$parseLsuffix(), r !== peg$FAILED ? (peg$c208.test(input.charAt(peg$currPos)) ? (p = input.charAt(peg$currPos), peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c209)), p === peg$FAILED && (p = null), p !== peg$FAILED ? (r = [r, p], e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)), e;
				}
				function peg$parseLsuffix() {
					var e;
					return input.substr(peg$currPos, 2) === peg$c210 ? (e = peg$c210, peg$currPos += 2) : (e = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c211)), e === peg$FAILED && (input.substr(peg$currPos, 2) === peg$c212 ? (e = peg$c212, peg$currPos += 2) : (e = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c213)), e === peg$FAILED && (peg$c214.test(input.charAt(peg$currPos)) ? (e = input.charAt(peg$currPos), peg$currPos++) : (e = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c215)))), e;
				}
				function peg$parseFloatConstant() {
					var e = peg$currPos, r = peg$parseDecimalFloatConstant(), p, i;
					return r === peg$FAILED && (r = peg$parseHexFloatConstant()), r !== peg$FAILED ? (p = peg$parseFloatSuffix(), p === peg$FAILED && (p = null), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c216(r, p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseDecimalFloatConstant() {
					var e = peg$currPos, r = peg$parseFraction(), p;
					if (r !== peg$FAILED ? (p = peg$parseExponent(), p === peg$FAILED && (p = null), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c217(r, p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e === peg$FAILED) {
						if (e = peg$currPos, r = [], peg$c177.test(input.charAt(peg$currPos)) ? (p = input.charAt(peg$currPos), peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c178)), p !== peg$FAILED) for (; p !== peg$FAILED;) r.push(p), peg$c177.test(input.charAt(peg$currPos)) ? (p = input.charAt(peg$currPos), peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c178));
						else r = peg$FAILED;
						r !== peg$FAILED ? (p = peg$parseExponent(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c218(r, p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED);
					}
					return e;
				}
				function peg$parseHexFloatConstant() {
					var e = peg$currPos, r = peg$parseHexPrefix(), p, i;
					if (r !== peg$FAILED ? (p = peg$parseHexFraction(), p !== peg$FAILED ? (i = peg$parseBinaryExponent(), i === peg$FAILED && (i = null), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c219(r, p, i), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e === peg$FAILED) if (e = peg$currPos, r = peg$parseHexPrefix(), r !== peg$FAILED) {
						if (p = [], i = peg$parseHexDigit(), i !== peg$FAILED) for (; i !== peg$FAILED;) p.push(i), i = peg$parseHexDigit();
						else p = peg$FAILED;
						p !== peg$FAILED ? (i = peg$parseBinaryExponent(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c220(r, p, i), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseFraction() {
					var e = peg$currPos, r = [], p, i, n;
					for (peg$c177.test(input.charAt(peg$currPos)) ? (p = input.charAt(peg$currPos), peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c178)); p !== peg$FAILED;) r.push(p), peg$c177.test(input.charAt(peg$currPos)) ? (p = input.charAt(peg$currPos), peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c178));
					if (r !== peg$FAILED) if (input.charCodeAt(peg$currPos) === 46 ? (p = peg$c221, peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c222)), p !== peg$FAILED) {
						if (i = [], peg$c177.test(input.charAt(peg$currPos)) ? (n = input.charAt(peg$currPos), peg$currPos++) : (n = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c178)), n !== peg$FAILED) for (; n !== peg$FAILED;) i.push(n), peg$c177.test(input.charAt(peg$currPos)) ? (n = input.charAt(peg$currPos), peg$currPos++) : (n = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c178));
						else i = peg$FAILED;
						i !== peg$FAILED ? (peg$savedPos = e, r = peg$c223(r, i), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					else peg$currPos = e, e = peg$FAILED;
					if (e === peg$FAILED) {
						if (e = peg$currPos, r = [], peg$c177.test(input.charAt(peg$currPos)) ? (p = input.charAt(peg$currPos), peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c178)), p !== peg$FAILED) for (; p !== peg$FAILED;) r.push(p), peg$c177.test(input.charAt(peg$currPos)) ? (p = input.charAt(peg$currPos), peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c178));
						else r = peg$FAILED;
						r !== peg$FAILED ? (input.charCodeAt(peg$currPos) === 46 ? (p = peg$c221, peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c222)), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c76(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED);
					}
					return e;
				}
				function peg$parseHexFraction() {
					for (var e = peg$currPos, r = [], p = peg$parseHexDigit(), i, n; p !== peg$FAILED;) r.push(p), p = peg$parseHexDigit();
					if (r !== peg$FAILED) if (input.charCodeAt(peg$currPos) === 46 ? (p = peg$c221, peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c222)), p !== peg$FAILED) {
						if (i = [], n = peg$parseHexDigit(), n !== peg$FAILED) for (; n !== peg$FAILED;) i.push(n), n = peg$parseHexDigit();
						else i = peg$FAILED;
						i !== peg$FAILED ? (peg$savedPos = e, r = peg$c223(r, i), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					else peg$currPos = e, e = peg$FAILED;
					if (e === peg$FAILED) {
						if (e = peg$currPos, r = [], p = peg$parseHexDigit(), p !== peg$FAILED) for (; p !== peg$FAILED;) r.push(p), p = peg$parseHexDigit();
						else r = peg$FAILED;
						r !== peg$FAILED ? (input.charCodeAt(peg$currPos) === 46 ? (p = peg$c221, peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c222)), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c224(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED);
					}
					return e;
				}
				function peg$parseExponent() {
					var e = peg$currPos, r, p, i, n;
					if (peg$c225.test(input.charAt(peg$currPos)) ? (r = input.charAt(peg$currPos), peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c226)), r !== peg$FAILED) if (peg$c227.test(input.charAt(peg$currPos)) ? (p = input.charAt(peg$currPos), peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c228)), p === peg$FAILED && (p = null), p !== peg$FAILED) {
						if (i = [], peg$c177.test(input.charAt(peg$currPos)) ? (n = input.charAt(peg$currPos), peg$currPos++) : (n = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c178)), n !== peg$FAILED) for (; n !== peg$FAILED;) i.push(n), peg$c177.test(input.charAt(peg$currPos)) ? (n = input.charAt(peg$currPos), peg$currPos++) : (n = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c178));
						else i = peg$FAILED;
						i !== peg$FAILED ? (peg$savedPos = e, r = peg$c229(r, p, i), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseBinaryExponent() {
					var e = peg$currPos, r, p, i, n;
					if (peg$c230.test(input.charAt(peg$currPos)) ? (r = input.charAt(peg$currPos), peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c231)), r !== peg$FAILED) if (peg$c227.test(input.charAt(peg$currPos)) ? (p = input.charAt(peg$currPos), peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c228)), p === peg$FAILED && (p = null), p !== peg$FAILED) {
						if (i = [], peg$c177.test(input.charAt(peg$currPos)) ? (n = input.charAt(peg$currPos), peg$currPos++) : (n = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c178)), n !== peg$FAILED) for (; n !== peg$FAILED;) i.push(n), peg$c177.test(input.charAt(peg$currPos)) ? (n = input.charAt(peg$currPos), peg$currPos++) : (n = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c178));
						else i = peg$FAILED;
						i !== peg$FAILED ? (peg$savedPos = e, r = peg$c232(r, i), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseFloatSuffix() {
					var e = peg$currPos, r;
					return peg$c233.test(input.charAt(peg$currPos)) ? (r = input.charAt(peg$currPos), peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c234)), r !== peg$FAILED && (peg$savedPos = e, r = peg$c26(r)), e = r, e;
				}
				function peg$parseEnumerationConstant() {
					var e = peg$currPos, r = peg$parseIdentifier();
					return r !== peg$FAILED && (peg$savedPos = e, r = peg$c235(r)), e = r, e;
				}
				function peg$parseCharacterConstant() {
					var e = peg$currPos, r, p, i, n, $;
					if (input.charCodeAt(peg$currPos) === 76 ? (r = peg$c236, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c237)), r === peg$FAILED && (r = null), r !== peg$FAILED) if (input.charCodeAt(peg$currPos) === 39 ? (p = peg$c238, peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c239)), p !== peg$FAILED) {
						for (i = [], n = peg$parseChar(); n !== peg$FAILED;) i.push(n), n = peg$parseChar();
						i !== peg$FAILED ? (input.charCodeAt(peg$currPos) === 39 ? (n = peg$c238, peg$currPos++) : (n = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c239)), n !== peg$FAILED ? ($ = peg$parseSpacing(), $ !== peg$FAILED ? (peg$savedPos = e, r = peg$c240(i), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseChar() {
					var e = peg$currPos, r = peg$parseEscape(), p;
					return r !== peg$FAILED && (peg$savedPos = e, r = peg$c26(r)), e = r, e === peg$FAILED && (e = peg$currPos, r = peg$currPos, peg$silentFails++, peg$c241.test(input.charAt(peg$currPos)) ? (p = input.charAt(peg$currPos), peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c242)), peg$silentFails--, p === peg$FAILED ? r = void 0 : (peg$currPos = r, r = peg$FAILED), r !== peg$FAILED ? (p = peg$parse_(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)), e;
				}
				function peg$parseEscape() {
					var e = peg$currPos, r = peg$parseSimpleEscape();
					return r === peg$FAILED && (r = peg$parseOctalEscape(), r === peg$FAILED && (r = peg$parseHexEscape(), r === peg$FAILED && (r = peg$parseUniversalCharacter()))), r !== peg$FAILED && (peg$savedPos = e, r = peg$c26(r)), e = r, e;
				}
				function peg$parseSimpleEscape() {
					var e = peg$currPos, r, p;
					return input.charCodeAt(peg$currPos) === 92 ? (r = peg$c243, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c244)), r !== peg$FAILED ? (peg$c245.test(input.charAt(peg$currPos)) ? (p = input.charAt(peg$currPos), peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c246)), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c247(r, p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseOctalEscape() {
					var e = peg$currPos, r, p, i, n;
					return input.charCodeAt(peg$currPos) === 92 ? (r = peg$c243, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c244)), r !== peg$FAILED ? (peg$c191.test(input.charAt(peg$currPos)) ? (p = input.charAt(peg$currPos), peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c192)), p !== peg$FAILED ? (peg$c191.test(input.charAt(peg$currPos)) ? (i = input.charAt(peg$currPos), peg$currPos++) : (i = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c192)), i === peg$FAILED && (i = null), i !== peg$FAILED ? (peg$c191.test(input.charAt(peg$currPos)) ? (n = input.charAt(peg$currPos), peg$currPos++) : (n = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c192)), n === peg$FAILED && (n = null), n !== peg$FAILED ? (peg$savedPos = e, r = peg$c248(r, p, i, n), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseHexEscape() {
					var e = peg$currPos, r, p, i;
					if (input.substr(peg$currPos, 2) === peg$c249 ? (r = peg$c249, peg$currPos += 2) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c250)), r !== peg$FAILED) {
						if (p = [], i = peg$parseHexDigit(), i !== peg$FAILED) for (; i !== peg$FAILED;) p.push(i), i = peg$parseHexDigit();
						else p = peg$FAILED;
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c251(r, p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseStringLiteral() {
					var e = peg$currPos, r, p;
					return input.charCodeAt(peg$currPos) === 76 ? (r = peg$c236, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c237)), r === peg$FAILED && (input.substr(peg$currPos, 2) === peg$c252 ? (r = peg$c252, peg$currPos += 2) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c253)), r === peg$FAILED && (input.charCodeAt(peg$currPos) === 117 ? (r = peg$c254, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c255)), r === peg$FAILED && (input.charCodeAt(peg$currPos) === 85 ? (r = peg$c256, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c257))))), r === peg$FAILED && (r = null), r !== peg$FAILED ? (p = peg$parseRawStringLiteral(), p === peg$FAILED && (p = peg$parseEscapedStringLiteral()), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c258(r, p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseRawStringLiteral() {
					var e = peg$currPos, r, p, i, n, $, F, l;
					if (input.charCodeAt(peg$currPos) === 82 ? (r = peg$c259, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c260)), r !== peg$FAILED) {
						if (p = [], i = peg$currPos, peg$c261.test(input.charAt(peg$currPos)) ? (n = input.charAt(peg$currPos), peg$currPos++) : (n = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c262)), n !== peg$FAILED) {
							for ($ = [], F = peg$parseRawStringChar(); F !== peg$FAILED;) $.push(F), F = peg$parseRawStringChar();
							$ !== peg$FAILED ? (peg$c261.test(input.charAt(peg$currPos)) ? (F = input.charAt(peg$currPos), peg$currPos++) : (F = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c262)), F !== peg$FAILED ? (l = peg$parseSpacing(), l !== peg$FAILED ? (peg$savedPos = i, n = peg$c76($), i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						} else peg$currPos = i, i = peg$FAILED;
						if (i !== peg$FAILED) for (; i !== peg$FAILED;) if (p.push(i), i = peg$currPos, peg$c261.test(input.charAt(peg$currPos)) ? (n = input.charAt(peg$currPos), peg$currPos++) : (n = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c262)), n !== peg$FAILED) {
							for ($ = [], F = peg$parseRawStringChar(); F !== peg$FAILED;) $.push(F), F = peg$parseRawStringChar();
							$ !== peg$FAILED ? (peg$c261.test(input.charAt(peg$currPos)) ? (F = input.charAt(peg$currPos), peg$currPos++) : (F = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c262)), F !== peg$FAILED ? (l = peg$parseSpacing(), l !== peg$FAILED ? (peg$savedPos = i, n = peg$c76($), i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						} else peg$currPos = i, i = peg$FAILED;
						else p = peg$FAILED;
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c263(p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseEscapedStringLiteral() {
					var e = peg$currPos, r = [], p = peg$currPos, i, n, $, F;
					if (peg$c261.test(input.charAt(peg$currPos)) ? (i = input.charAt(peg$currPos), peg$currPos++) : (i = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c262)), i !== peg$FAILED) {
						for (n = [], $ = peg$parseStringChar(); $ !== peg$FAILED;) n.push($), $ = peg$parseStringChar();
						n !== peg$FAILED ? (peg$c261.test(input.charAt(peg$currPos)) ? ($ = input.charAt(peg$currPos), peg$currPos++) : ($ = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c262)), $ !== peg$FAILED ? (F = peg$parseSpacing(), F !== peg$FAILED ? (peg$savedPos = p, i = peg$c76(n), p = i) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED);
					} else peg$currPos = p, p = peg$FAILED;
					if (p !== peg$FAILED) for (; p !== peg$FAILED;) if (r.push(p), p = peg$currPos, peg$c261.test(input.charAt(peg$currPos)) ? (i = input.charAt(peg$currPos), peg$currPos++) : (i = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c262)), i !== peg$FAILED) {
						for (n = [], $ = peg$parseStringChar(); $ !== peg$FAILED;) n.push($), $ = peg$parseStringChar();
						n !== peg$FAILED ? (peg$c261.test(input.charAt(peg$currPos)) ? ($ = input.charAt(peg$currPos), peg$currPos++) : ($ = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c262)), $ !== peg$FAILED ? (F = peg$parseSpacing(), F !== peg$FAILED ? (peg$savedPos = p, i = peg$c76(n), p = i) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED);
					} else peg$currPos = p, p = peg$FAILED;
					else r = peg$FAILED;
					return r !== peg$FAILED && (peg$savedPos = e, r = peg$c263(r)), e = r, e;
				}
				function peg$parseRawStringChar() {
					var e = peg$currPos, r = peg$currPos, p;
					return peg$silentFails++, peg$c264.test(input.charAt(peg$currPos)) ? (p = input.charAt(peg$currPos), peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c265)), peg$silentFails--, p === peg$FAILED ? r = void 0 : (peg$currPos = r, r = peg$FAILED), r !== peg$FAILED ? (p = peg$parse_(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseStringChar() {
					var e = peg$parseEscape(), r, p;
					return e === peg$FAILED && (e = peg$currPos, r = peg$currPos, peg$silentFails++, peg$c266.test(input.charAt(peg$currPos)) ? (p = input.charAt(peg$currPos), peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c267)), peg$silentFails--, p === peg$FAILED ? r = void 0 : (peg$currPos = r, r = peg$FAILED), r !== peg$FAILED ? (p = peg$parse_(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)), e;
				}
				function peg$parseLBRK() {
					var e = peg$currPos, r, p;
					return input.charCodeAt(peg$currPos) === 91 ? (r = peg$c268, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c269)), r !== peg$FAILED ? (p = peg$parseSpacing(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseRBRK() {
					var e = peg$currPos, r, p;
					return input.charCodeAt(peg$currPos) === 93 ? (r = peg$c270, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c271)), r !== peg$FAILED ? (p = peg$parseSpacing(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseLPAR() {
					var e = peg$currPos, r, p;
					return input.charCodeAt(peg$currPos) === 40 ? (r = peg$c272, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c273)), r !== peg$FAILED ? (p = peg$parseSpacing(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseRPAR() {
					var e = peg$currPos, r, p;
					return input.charCodeAt(peg$currPos) === 41 ? (r = peg$c274, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c275)), r !== peg$FAILED ? (p = peg$parseSpacing(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseLWING() {
					var e = peg$currPos, r, p;
					return input.charCodeAt(peg$currPos) === 123 ? (r = peg$c276, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c277)), r !== peg$FAILED ? (p = peg$parseSpacing(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseRWING() {
					var e = peg$currPos, r, p;
					return input.charCodeAt(peg$currPos) === 125 ? (r = peg$c278, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c279)), r !== peg$FAILED ? (p = peg$parseSpacing(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseDOT() {
					var e = peg$currPos, r, p;
					return input.charCodeAt(peg$currPos) === 46 ? (r = peg$c221, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c222)), r !== peg$FAILED ? (p = peg$parseSpacing(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parsePTR() {
					var e = peg$currPos, r, p;
					return input.substr(peg$currPos, 2) === peg$c280 ? (r = peg$c280, peg$currPos += 2) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c281)), r !== peg$FAILED ? (p = peg$parseSpacing(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseINC() {
					var e = peg$currPos, r, p;
					return input.substr(peg$currPos, 2) === peg$c282 ? (r = peg$c282, peg$currPos += 2) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c283)), r !== peg$FAILED ? (p = peg$parseSpacing(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseDEC() {
					var e = peg$currPos, r, p;
					return input.substr(peg$currPos, 2) === peg$c284 ? (r = peg$c284, peg$currPos += 2) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c285)), r !== peg$FAILED ? (p = peg$parseSpacing(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseAND() {
					var e = peg$currPos, r, p, i;
					return input.charCodeAt(peg$currPos) === 38 ? (r = peg$c286, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c287)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, peg$c288.test(input.charAt(peg$currPos)) ? (i = input.charAt(peg$currPos), peg$currPos++) : (i = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c289)), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseSTAR() {
					var e = peg$currPos, r, p, i;
					return input.charCodeAt(peg$currPos) === 42 ? (r = peg$c290, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c291)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, peg$c292.test(input.charAt(peg$currPos)) ? (i = input.charAt(peg$currPos), peg$currPos++) : (i = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c293)), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parsePLUS() {
					var e = peg$currPos, r, p, i;
					return input.charCodeAt(peg$currPos) === 43 ? (r = peg$c294, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c295)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, peg$c296.test(input.charAt(peg$currPos)) ? (i = input.charAt(peg$currPos), peg$currPos++) : (i = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c297)), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseMINUS() {
					var e = peg$currPos, r, p, i;
					return input.charCodeAt(peg$currPos) === 45 ? (r = peg$c298, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c299)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, peg$c300.test(input.charAt(peg$currPos)) ? (i = input.charAt(peg$currPos), peg$currPos++) : (i = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c301)), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseTILDA() {
					var e = peg$currPos, r, p;
					return input.charCodeAt(peg$currPos) === 126 ? (r = peg$c302, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c303)), r !== peg$FAILED ? (p = peg$parseSpacing(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseBANG() {
					var e = peg$currPos, r, p, i;
					return input.charCodeAt(peg$currPos) === 33 ? (r = peg$c304, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c305)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, peg$c292.test(input.charAt(peg$currPos)) ? (i = input.charAt(peg$currPos), peg$currPos++) : (i = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c293)), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseDIV() {
					var e = peg$currPos, r, p, i;
					return input.charCodeAt(peg$currPos) === 47 ? (r = peg$c306, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c307)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, peg$c292.test(input.charAt(peg$currPos)) ? (i = input.charAt(peg$currPos), peg$currPos++) : (i = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c293)), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseMOD() {
					var e = peg$currPos, r, p, i;
					return input.charCodeAt(peg$currPos) === 37 ? (r = peg$c308, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c309)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, peg$c310.test(input.charAt(peg$currPos)) ? (i = input.charAt(peg$currPos), peg$currPos++) : (i = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c311)), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseLEFT() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 2) === peg$c312 ? (r = peg$c312, peg$currPos += 2) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c313)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, peg$c292.test(input.charAt(peg$currPos)) ? (i = input.charAt(peg$currPos), peg$currPos++) : (i = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c293)), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseRIGHT() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 2) === peg$c314 ? (r = peg$c314, peg$currPos += 2) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c315)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, peg$c292.test(input.charAt(peg$currPos)) ? (i = input.charAt(peg$currPos), peg$currPos++) : (i = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c293)), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseLT() {
					var e = peg$currPos, r, p, i;
					return input.charCodeAt(peg$currPos) === 60 ? (r = peg$c316, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c317)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, peg$c292.test(input.charAt(peg$currPos)) ? (i = input.charAt(peg$currPos), peg$currPos++) : (i = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c293)), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseGT() {
					var e = peg$currPos, r, p, i;
					return input.charCodeAt(peg$currPos) === 62 ? (r = peg$c318, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c319)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, peg$c292.test(input.charAt(peg$currPos)) ? (i = input.charAt(peg$currPos), peg$currPos++) : (i = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c293)), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseLE() {
					var e = peg$currPos, r, p;
					return input.substr(peg$currPos, 2) === peg$c320 ? (r = peg$c320, peg$currPos += 2) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c321)), r !== peg$FAILED ? (p = peg$parseSpacing(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseGE() {
					var e = peg$currPos, r, p;
					return input.substr(peg$currPos, 2) === peg$c322 ? (r = peg$c322, peg$currPos += 2) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c323)), r !== peg$FAILED ? (p = peg$parseSpacing(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseEQUEQU() {
					var e = peg$currPos, r, p;
					return input.substr(peg$currPos, 2) === peg$c324 ? (r = peg$c324, peg$currPos += 2) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c325)), r !== peg$FAILED ? (p = peg$parseSpacing(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseBANGEQU() {
					var e = peg$currPos, r, p;
					return input.substr(peg$currPos, 2) === peg$c326 ? (r = peg$c326, peg$currPos += 2) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c327)), r !== peg$FAILED ? (p = peg$parseSpacing(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseHAT() {
					var e = peg$currPos, r, p, i;
					return input.charCodeAt(peg$currPos) === 94 ? (r = peg$c328, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c329)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, peg$c292.test(input.charAt(peg$currPos)) ? (i = input.charAt(peg$currPos), peg$currPos++) : (i = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c293)), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseOR() {
					var e = peg$currPos, r, p, i;
					return input.charCodeAt(peg$currPos) === 124 ? (r = peg$c330, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c331)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, peg$c292.test(input.charAt(peg$currPos)) ? (i = input.charAt(peg$currPos), peg$currPos++) : (i = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c293)), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseANDAND() {
					var e = peg$currPos, r, p;
					return input.substr(peg$currPos, 2) === peg$c332 ? (r = peg$c332, peg$currPos += 2) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c333)), r !== peg$FAILED ? (p = peg$parseSpacing(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseOROR() {
					var e = peg$currPos, r, p;
					return input.substr(peg$currPos, 2) === peg$c334 ? (r = peg$c334, peg$currPos += 2) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c335)), r !== peg$FAILED ? (p = peg$parseSpacing(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseQUERY() {
					var e = peg$currPos, r, p;
					return input.charCodeAt(peg$currPos) === 63 ? (r = peg$c336, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c337)), r !== peg$FAILED ? (p = peg$parseSpacing(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseCOLON() {
					var e = peg$currPos, r, p, i;
					return input.charCodeAt(peg$currPos) === 58 ? (r = peg$c338, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c339)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, peg$c340.test(input.charAt(peg$currPos)) ? (i = input.charAt(peg$currPos), peg$currPos++) : (i = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c341)), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseSEMI() {
					var e = peg$currPos, r, p;
					return input.charCodeAt(peg$currPos) === 59 ? (r = peg$c342, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c343)), r !== peg$FAILED ? (p = peg$parseSpacing(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseELLIPSIS() {
					var e = peg$currPos, r, p;
					return input.substr(peg$currPos, 3) === peg$c344 ? (r = peg$c344, peg$currPos += 3) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c345)), r !== peg$FAILED ? (p = peg$parseSpacing(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseEQU() {
					var e = peg$currPos, r, p, i;
					return input.charCodeAt(peg$currPos) === 61 ? (r = peg$c346, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c347)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, input.charCodeAt(peg$currPos) === 61 ? (i = peg$c346, peg$currPos++) : (i = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c347)), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseSTAREQU() {
					var e = peg$currPos, r, p;
					return input.substr(peg$currPos, 2) === peg$c348 ? (r = peg$c348, peg$currPos += 2) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c349)), r !== peg$FAILED ? (p = peg$parseSpacing(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseDIVEQU() {
					var e = peg$currPos, r, p;
					return input.substr(peg$currPos, 2) === peg$c350 ? (r = peg$c350, peg$currPos += 2) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c351)), r !== peg$FAILED ? (p = peg$parseSpacing(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseMODEQU() {
					var e = peg$currPos, r, p;
					return input.substr(peg$currPos, 2) === peg$c352 ? (r = peg$c352, peg$currPos += 2) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c353)), r !== peg$FAILED ? (p = peg$parseSpacing(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parsePLUSEQU() {
					var e = peg$currPos, r, p;
					return input.substr(peg$currPos, 2) === peg$c354 ? (r = peg$c354, peg$currPos += 2) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c355)), r !== peg$FAILED ? (p = peg$parseSpacing(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseMINUSEQU() {
					var e = peg$currPos, r, p;
					return input.substr(peg$currPos, 2) === peg$c356 ? (r = peg$c356, peg$currPos += 2) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c357)), r !== peg$FAILED ? (p = peg$parseSpacing(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseLEFTEQU() {
					var e = peg$currPos, r, p;
					return input.substr(peg$currPos, 3) === peg$c358 ? (r = peg$c358, peg$currPos += 3) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c359)), r !== peg$FAILED ? (p = peg$parseSpacing(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseRIGHTEQU() {
					var e = peg$currPos, r, p;
					return input.substr(peg$currPos, 3) === peg$c360 ? (r = peg$c360, peg$currPos += 3) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c361)), r !== peg$FAILED ? (p = peg$parseSpacing(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseANDEQU() {
					var e = peg$currPos, r, p;
					return input.substr(peg$currPos, 2) === peg$c362 ? (r = peg$c362, peg$currPos += 2) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c363)), r !== peg$FAILED ? (p = peg$parseSpacing(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseHATEQU() {
					var e = peg$currPos, r, p;
					return input.substr(peg$currPos, 2) === peg$c364 ? (r = peg$c364, peg$currPos += 2) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c365)), r !== peg$FAILED ? (p = peg$parseSpacing(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseOREQU() {
					var e = peg$currPos, r, p;
					return input.substr(peg$currPos, 2) === peg$c366 ? (r = peg$c366, peg$currPos += 2) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c367)), r !== peg$FAILED ? (p = peg$parseSpacing(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseCOMMA() {
					var e = peg$currPos, r, p;
					return input.charCodeAt(peg$currPos) === 44 ? (r = peg$c368, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c369)), r !== peg$FAILED ? (p = peg$parseSpacing(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseSCOPEOP() {
					var e = peg$currPos, r, p;
					return input.substr(peg$currPos, 2) === peg$c370 ? (r = peg$c370, peg$currPos += 2) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c371)), r !== peg$FAILED ? (p = peg$parseSpacing(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseEOT() {
					var e = peg$currPos, r;
					return peg$silentFails++, r = peg$parse_(), peg$silentFails--, r === peg$FAILED ? e = void 0 : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parse_() {
					var e;
					return input.length > peg$currPos ? (e = input.charAt(peg$currPos), peg$currPos++) : (e = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c372)), e;
				}
				function buildRecursiveBinop(e, r) {
					for (var p = e, i = 0; i < r.length; i++) p = addPositionInfo({
						type: "BinOpExpression",
						left: p,
						op: r[i][0],
						right: r[i][1]
					});
					return p;
				}
				function addPositionInfo(e) {
					var r = peg$computePosDetails(peg$currPos);
					return e.eLine = r.line, e.eColumn = r.column, e.eOffset = peg$currPos, r = peg$computePosDetails(peg$savedPos), e.sLine = r.line, e.sColumn = r.column, e.sOffset = peg$savedPos, e;
				}
				if (peg$result = peg$startRuleFunction(), peg$result !== peg$FAILED && peg$currPos === input.length) return peg$result;
				throw peg$result !== peg$FAILED && peg$currPos < input.length && peg$fail({
					type: "end",
					description: "end of input"
				}), peg$buildException(null, peg$maxFailExpected, peg$maxFailPos < input.length ? input.charAt(peg$maxFailPos) : null, peg$maxFailPos < input.length ? peg$computeLocation(peg$maxFailPos, peg$maxFailPos + 1) : peg$computeLocation(peg$maxFailPos, peg$maxFailPos));
			}
			return {
				SyntaxError: peg$SyntaxError,
				parse: peg$parse
			};
		})();
	})), require_prepast = __commonJSMin(((exports, module) => {
		module.exports = (function() {
			"use strict";
			function peg$subclass(e, r) {
				function p() {
					this.constructor = e;
				}
				p.prototype = r.prototype, e.prototype = new p();
			}
			function peg$SyntaxError(e, r, p, i) {
				this.message = e, this.expected = r, this.found = p, this.location = i, this.name = "SyntaxError", typeof Error.captureStackTrace == "function" && Error.captureStackTrace(this, peg$SyntaxError);
			}
			peg$subclass(peg$SyntaxError, Error);
			function peg$parse(input) {
				var options = arguments.length > 1 ? arguments[1] : {}, parser = this, peg$FAILED = {}, peg$startRuleFunctions = { TranslationUnit: peg$parseTranslationUnit }, peg$startRuleFunction = peg$parseTranslationUnit, peg$c0 = function(e, r) {
					return addPositionInfo({
						type: "Code",
						val: e,
						space: r
					});
				}, peg$c1 = function(e) {
					return addPositionInfo({
						type: "TranslationUnit",
						lines: e
					});
				}, peg$c2 = function(e, r) {
					return e.space = r, e;
				}, peg$c3 = function(e) {
					return addPositionInfo({
						type: "PrepUndef",
						Identifier: e
					});
				}, peg$c4 = function(e, r) {
					return addPositionInfo({
						type: "PrepSimpleMacro",
						Identifier: e,
						Replacement: r
					});
				}, peg$c5 = function(e, r, p) {
					return addPositionInfo({
						type: "PrepFunctionMacro",
						Identifier: e,
						Args: r,
						Replacement: p
					});
				}, peg$c6 = function(e) {
					return e;
				}, peg$c7 = function(e, r) {
					return [e].concat(r);
				}, peg$c8 = function(e, r, p) {
					return {
						type: "PrepFunctionMacroCall",
						Identifier: e,
						Args: r,
						space: p
					};
				}, peg$c9 = function(e) {
					for (var r = [], p = null, i = 0; i < e.length; i++) e[i].type === "Seperator" ? p === null ? p = e[i] : (p.val += p.space + e[i].val, p.space = e[i].space) : (p !== null && (r.push(p), p = null), r.push(e[i]));
					return p !== null && r.push(p), r;
				}, peg$c10 = function(e) {
					return addPositionInfo({
						type: "PrepIncludeLib",
						name: e
					});
				}, peg$c11 = function(e) {
					return addPositionInfo({
						type: "PrepIncludeLocal",
						name: e
					});
				}, peg$c12 = /^[\/\\.]/, peg$c13 = {
					type: "class",
					value: "[/\\\\.]",
					description: "[/\\\\.]"
				}, peg$c14 = function(e) {
					return e.join("");
				}, peg$c15 = function(e) {
					return addPositionInfo({
						type: "PrepIfdef",
						Identifier: e
					});
				}, peg$c16 = function(e) {
					return addPositionInfo({
						type: "PrepIfndef",
						Identifier: e
					});
				}, peg$c17 = function() {
					return addPositionInfo({ type: "PrepEndif" });
				}, peg$c18 = function() {
					return addPositionInfo({ type: "PrepElse" });
				}, peg$c19 = "#", peg$c20 = {
					type: "literal",
					value: "#",
					description: "\"#\""
				}, peg$c21 = "define", peg$c22 = {
					type: "literal",
					value: "define",
					description: "\"define\""
				}, peg$c23 = "undef", peg$c24 = {
					type: "literal",
					value: "undef",
					description: "\"undef\""
				}, peg$c25 = "include", peg$c26 = {
					type: "literal",
					value: "include",
					description: "\"include\""
				}, peg$c27 = "ifdef", peg$c28 = {
					type: "literal",
					value: "ifdef",
					description: "\"ifdef\""
				}, peg$c29 = "ifndef", peg$c30 = {
					type: "literal",
					value: "ifndef",
					description: "\"ifndef\""
				}, peg$c31 = "endif", peg$c32 = {
					type: "literal",
					value: "endif",
					description: "\"endif\""
				}, peg$c33 = "else", peg$c34 = {
					type: "literal",
					value: "else",
					description: "\"else\""
				}, peg$c35 = function(e) {
					return e.join("");
				}, peg$c36 = /^[ \t\x0B\f]/, peg$c37 = {
					type: "class",
					value: "[ \\t\\u000B\\u000C]",
					description: "[ \\t\\u000B\\u000C]"
				}, peg$c38 = /^[ \n\r\t\x0B\f]/, peg$c39 = {
					type: "class",
					value: "[ \\n\\r\\t\\u000B\\u000C]",
					description: "[ \\n\\r\\t\\u000B\\u000C]"
				}, peg$c40 = "/*", peg$c41 = {
					type: "literal",
					value: "/*",
					description: "\"/*\""
				}, peg$c42 = "*/", peg$c43 = {
					type: "literal",
					value: "*/",
					description: "\"*/\""
				}, peg$c44 = function(e) {
					return "";
				}, peg$c45 = "//", peg$c46 = {
					type: "literal",
					value: "//",
					description: "\"//\""
				}, peg$c47 = `
`, peg$c48 = {
					type: "literal",
					value: `
`,
					description: "\"\\n\""
				}, peg$c49 = "auto", peg$c50 = {
					type: "literal",
					value: "auto",
					description: "\"auto\""
				}, peg$c51 = "break", peg$c52 = {
					type: "literal",
					value: "break",
					description: "\"break\""
				}, peg$c53 = "case", peg$c54 = {
					type: "literal",
					value: "case",
					description: "\"case\""
				}, peg$c55 = "char", peg$c56 = {
					type: "literal",
					value: "char",
					description: "\"char\""
				}, peg$c57 = "const", peg$c58 = {
					type: "literal",
					value: "const",
					description: "\"const\""
				}, peg$c59 = "continue", peg$c60 = {
					type: "literal",
					value: "continue",
					description: "\"continue\""
				}, peg$c61 = "default", peg$c62 = {
					type: "literal",
					value: "default",
					description: "\"default\""
				}, peg$c63 = "double", peg$c64 = {
					type: "literal",
					value: "double",
					description: "\"double\""
				}, peg$c65 = "do", peg$c66 = {
					type: "literal",
					value: "do",
					description: "\"do\""
				}, peg$c67 = "enum", peg$c68 = {
					type: "literal",
					value: "enum",
					description: "\"enum\""
				}, peg$c69 = "extern", peg$c70 = {
					type: "literal",
					value: "extern",
					description: "\"extern\""
				}, peg$c71 = "float", peg$c72 = {
					type: "literal",
					value: "float",
					description: "\"float\""
				}, peg$c73 = "for", peg$c74 = {
					type: "literal",
					value: "for",
					description: "\"for\""
				}, peg$c75 = "goto", peg$c76 = {
					type: "literal",
					value: "goto",
					description: "\"goto\""
				}, peg$c77 = "if", peg$c78 = {
					type: "literal",
					value: "if",
					description: "\"if\""
				}, peg$c79 = "int", peg$c80 = {
					type: "literal",
					value: "int",
					description: "\"int\""
				}, peg$c81 = "inline", peg$c82 = {
					type: "literal",
					value: "inline",
					description: "\"inline\""
				}, peg$c83 = "long", peg$c84 = {
					type: "literal",
					value: "long",
					description: "\"long\""
				}, peg$c85 = "register", peg$c86 = {
					type: "literal",
					value: "register",
					description: "\"register\""
				}, peg$c87 = "restrict", peg$c88 = {
					type: "literal",
					value: "restrict",
					description: "\"restrict\""
				}, peg$c89 = "return", peg$c90 = {
					type: "literal",
					value: "return",
					description: "\"return\""
				}, peg$c91 = "short", peg$c92 = {
					type: "literal",
					value: "short",
					description: "\"short\""
				}, peg$c93 = "signed", peg$c94 = {
					type: "literal",
					value: "signed",
					description: "\"signed\""
				}, peg$c95 = "sizeof", peg$c96 = {
					type: "literal",
					value: "sizeof",
					description: "\"sizeof\""
				}, peg$c97 = "static", peg$c98 = {
					type: "literal",
					value: "static",
					description: "\"static\""
				}, peg$c99 = "struct", peg$c100 = {
					type: "literal",
					value: "struct",
					description: "\"struct\""
				}, peg$c101 = "switch", peg$c102 = {
					type: "literal",
					value: "switch",
					description: "\"switch\""
				}, peg$c103 = "typedef", peg$c104 = {
					type: "literal",
					value: "typedef",
					description: "\"typedef\""
				}, peg$c105 = "union", peg$c106 = {
					type: "literal",
					value: "union",
					description: "\"union\""
				}, peg$c107 = "unsigned", peg$c108 = {
					type: "literal",
					value: "unsigned",
					description: "\"unsigned\""
				}, peg$c109 = "void", peg$c110 = {
					type: "literal",
					value: "void",
					description: "\"void\""
				}, peg$c111 = "volatile", peg$c112 = {
					type: "literal",
					value: "volatile",
					description: "\"volatile\""
				}, peg$c113 = "while", peg$c114 = {
					type: "literal",
					value: "while",
					description: "\"while\""
				}, peg$c115 = "_Bool", peg$c116 = {
					type: "literal",
					value: "_Bool",
					description: "\"_Bool\""
				}, peg$c117 = "_Complex", peg$c118 = {
					type: "literal",
					value: "_Complex",
					description: "\"_Complex\""
				}, peg$c119 = "_stdcall", peg$c120 = {
					type: "literal",
					value: "_stdcall",
					description: "\"_stdcall\""
				}, peg$c121 = "__declspec", peg$c122 = {
					type: "literal",
					value: "__declspec",
					description: "\"__declspec\""
				}, peg$c123 = "__attribute__", peg$c124 = {
					type: "literal",
					value: "__attribute__",
					description: "\"__attribute__\""
				}, peg$c125 = "namespace", peg$c126 = {
					type: "literal",
					value: "namespace",
					description: "\"namespace\""
				}, peg$c127 = "using", peg$c128 = {
					type: "literal",
					value: "using",
					description: "\"using\""
				}, peg$c129 = "true", peg$c130 = {
					type: "literal",
					value: "true",
					description: "\"true\""
				}, peg$c131 = "false", peg$c132 = {
					type: "literal",
					value: "false",
					description: "\"false\""
				}, peg$c133 = "_Imaginary", peg$c134 = {
					type: "literal",
					value: "_Imaginary",
					description: "\"_Imaginary\""
				}, peg$c135 = function(e, r, p) {
					return {
						type: "Identifier",
						val: e + r.join(""),
						space: p
					};
				}, peg$c136 = /^[\r\n,)]/, peg$c137 = {
					type: "class",
					value: "[\\r\\n,)]",
					description: "[\\r\\n,)]"
				}, peg$c138 = function(e, r) {
					return {
						type: "Seperator",
						val: e,
						space: r
					};
				}, peg$c139 = /^[\r\n]/, peg$c140 = {
					type: "class",
					value: "[\\r\\n]",
					description: "[\\r\\n]"
				}, peg$c141 = function(e, r) {
					return {
						type: "Seperator",
						val: handleConstant(input, e),
						space: r
					};
				}, peg$c142 = /^[a-z]/, peg$c143 = {
					type: "class",
					value: "[a-z]",
					description: "[a-z]"
				}, peg$c144 = /^[A-Z]/, peg$c145 = {
					type: "class",
					value: "[A-Z]",
					description: "[A-Z]"
				}, peg$c146 = /^[_]/, peg$c147 = {
					type: "class",
					value: "[_]",
					description: "[_]"
				}, peg$c148 = /^[0-9]/, peg$c149 = {
					type: "class",
					value: "[0-9]",
					description: "[0-9]"
				}, peg$c150 = "\\u", peg$c151 = {
					type: "literal",
					value: "\\u",
					description: "\"\\\\u\""
				}, peg$c152 = function(e) {
					return String.fromCharCode(e);
				}, peg$c153 = "\\U", peg$c154 = {
					type: "literal",
					value: "\\U",
					description: "\"\\\\U\""
				}, peg$c155 = function(e) {
					return parseInt(e.join(""), 16);
				}, peg$c156 = /^[a-f]/, peg$c157 = {
					type: "class",
					value: "[a-f]",
					description: "[a-f]"
				}, peg$c158 = /^[A-F]/, peg$c159 = {
					type: "class",
					value: "[A-F]",
					description: "[A-F]"
				}, peg$c160 = function(e) {
					return e;
				}, peg$c161 = function(e, r) {
					return e;
				}, peg$c162 = /^[1-9]/, peg$c163 = {
					type: "class",
					value: "[1-9]",
					description: "[1-9]"
				}, peg$c164 = function(e, r) {
					return addPositionInfo({
						type: "DecimalConstant",
						value: e + r.join("")
					});
				}, peg$c165 = "0", peg$c166 = {
					type: "literal",
					value: "0",
					description: "\"0\""
				}, peg$c167 = /^[0-7]/, peg$c168 = {
					type: "class",
					value: "[0-7]",
					description: "[0-7]"
				}, peg$c169 = function(e) {
					return e.length > 0 ? addPositionInfo({
						type: "OctalConstant",
						value: e.join("")
					}) : addPositionInfo({
						type: "OctalConstant",
						value: "0"
					});
				}, peg$c170 = function(e) {
					return addPositionInfo({
						type: "HexConstant",
						value: e.join("")
					});
				}, peg$c171 = "0x", peg$c172 = {
					type: "literal",
					value: "0x",
					description: "\"0x\""
				}, peg$c173 = "0X", peg$c174 = {
					type: "literal",
					value: "0X",
					description: "\"0X\""
				}, peg$c175 = "0b", peg$c176 = {
					type: "literal",
					value: "0b",
					description: "\"0b\""
				}, peg$c177 = /^[0-1]/, peg$c178 = {
					type: "class",
					value: "[0-1]",
					description: "[0-1]"
				}, peg$c179 = function(e) {
					return addPositionInfo({
						type: "BinaryConstant",
						value: e.join("")
					});
				}, peg$c180 = /^[uU]/, peg$c181 = {
					type: "class",
					value: "[uU]",
					description: "[uU]"
				}, peg$c182 = "ll", peg$c183 = {
					type: "literal",
					value: "ll",
					description: "\"ll\""
				}, peg$c184 = "LL", peg$c185 = {
					type: "literal",
					value: "LL",
					description: "\"LL\""
				}, peg$c186 = /^[lL]/, peg$c187 = {
					type: "class",
					value: "[lL]",
					description: "[lL]"
				}, peg$c188 = function(e, r) {
					return r ? addPositionInfo({
						type: "FloatConstant",
						Expression: e
					}) : e;
				}, peg$c189 = function(e, r) {
					return addPositionInfo({
						type: "DecimalFloatConstant",
						value: e + r || ""
					});
				}, peg$c190 = function(e, r) {
					return addPositionInfo({
						type: "DecimalFloatConstant",
						value: e.join("") + r
					});
				}, peg$c191 = function(e, r, p) {
					return addPositionInfo({
						type: "HexFloatConstant",
						value: e + r + p || ""
					});
				}, peg$c192 = function(e, r, p) {
					return addPositionInfo({
						type: "HexFloatConstant",
						value: e + r.join("") + p
					});
				}, peg$c193 = ".", peg$c194 = {
					type: "literal",
					value: ".",
					description: "\".\""
				}, peg$c195 = function(e, r) {
					return e.join("") + "." + r.join("");
				}, peg$c196 = function(e) {
					return e.join("") + ".";
				}, peg$c197 = /^[eE]/, peg$c198 = {
					type: "class",
					value: "[eE]",
					description: "[eE]"
				}, peg$c199 = /^[+\-]/, peg$c200 = {
					type: "class",
					value: "[+\\-]",
					description: "[+\\-]"
				}, peg$c201 = function(e, r, p) {
					return e + (r || "") + p.join("");
				}, peg$c202 = /^[pP]/, peg$c203 = {
					type: "class",
					value: "[pP]",
					description: "[pP]"
				}, peg$c204 = function(e, r) {
					return e + r.join("");
				}, peg$c205 = /^[flFL]/, peg$c206 = {
					type: "class",
					value: "[flFL]",
					description: "[flFL]"
				}, peg$c207 = function(e) {
					return addPositionInfo({
						type: "EnumerationConstant",
						Identifier: e
					});
				}, peg$c208 = "L", peg$c209 = {
					type: "literal",
					value: "L",
					description: "\"L\""
				}, peg$c210 = "'", peg$c211 = {
					type: "literal",
					value: "'",
					description: `"'"`
				}, peg$c212 = function(e) {
					return addPositionInfo({
						type: "CharacterConstant",
						Char: e
					});
				}, peg$c213 = /^['\n\\]/, peg$c214 = {
					type: "class",
					value: "['\\n\\\\]",
					description: "['\\n\\\\]"
				}, peg$c215 = "\\", peg$c216 = {
					type: "literal",
					value: "\\",
					description: "\"\\\\\""
				}, peg$c217 = /^['"?\\abfnrtv]/, peg$c218 = {
					type: "class",
					value: `['\\"?\\\\abfnrtv]`,
					description: `['\\"?\\\\abfnrtv]`
				}, peg$c219 = function(a, b) {
					return eval("\"" + a + b + "\"");
				}, peg$c220 = function(a, b, c, d) {
					var ret = "\"";
					return ret += a, ret += b, c && (ret += c), d && (ret += d), ret += "\"", eval(ret);
				}, peg$c221 = "\\x", peg$c222 = {
					type: "literal",
					value: "\\x",
					description: "\"\\\\x\""
				}, peg$c223 = function(a, b) {
					return eval("\"" + a + b.join("") + "\"");
				}, peg$c224 = "u8", peg$c225 = {
					type: "literal",
					value: "u8",
					description: "\"u8\""
				}, peg$c226 = "u", peg$c227 = {
					type: "literal",
					value: "u",
					description: "\"u\""
				}, peg$c228 = "U", peg$c229 = {
					type: "literal",
					value: "U",
					description: "\"U\""
				}, peg$c230 = function(e, r) {
					return addPositionInfo({
						type: "StringLiteral",
						prefix: e,
						value: r
					});
				}, peg$c231 = "R", peg$c232 = {
					type: "literal",
					value: "R",
					description: "\"R\""
				}, peg$c233 = /^["]/, peg$c234 = {
					type: "class",
					value: "[\"]",
					description: "[\"]"
				}, peg$c235 = function(e) {
					return e.join("");
				}, peg$c236 = /^["\n]/, peg$c237 = {
					type: "class",
					value: "[\\\"\\n]",
					description: "[\\\"\\n]"
				}, peg$c238 = /^["\n\\]/, peg$c239 = {
					type: "class",
					value: "[\\\"\\n\\\\]",
					description: "[\\\"\\n\\\\]"
				}, peg$c240 = "(", peg$c241 = {
					type: "literal",
					value: "(",
					description: "\"(\""
				}, peg$c242 = ")", peg$c243 = {
					type: "literal",
					value: ")",
					description: "\")\""
				}, peg$c244 = ",", peg$c245 = {
					type: "literal",
					value: ",",
					description: "\",\""
				}, peg$c246 = "<", peg$c247 = {
					type: "literal",
					value: "<",
					description: "\"<\""
				}, peg$c248 = /^[=]/, peg$c249 = {
					type: "class",
					value: "[=]",
					description: "[=]"
				}, peg$c250 = ">", peg$c251 = {
					type: "literal",
					value: ">",
					description: "\">\""
				}, peg$c252 = "\"", peg$c253 = {
					type: "literal",
					value: "\"",
					description: "\"\\\"\""
				}, peg$c254 = {
					type: "any",
					description: "any character"
				}, peg$currPos = 0, peg$savedPos = 0, peg$posDetailsCache = [{
					line: 1,
					column: 1,
					seenCR: !1
				}], peg$maxFailPos = 0, peg$maxFailExpected = [], peg$silentFails = 0, peg$result;
				if ("startRule" in options) {
					if (!(options.startRule in peg$startRuleFunctions)) throw new Error(`Can't start parsing from rule "` + options.startRule + "\".");
					peg$startRuleFunction = peg$startRuleFunctions[options.startRule];
				}
				function text() {
					return input.substring(peg$savedPos, peg$currPos);
				}
				function location() {
					return peg$computeLocation(peg$savedPos, peg$currPos);
				}
				function expected(e) {
					throw peg$buildException(null, [{
						type: "other",
						description: e
					}], input.substring(peg$savedPos, peg$currPos), peg$computeLocation(peg$savedPos, peg$currPos));
				}
				function error(e) {
					throw peg$buildException(e, null, input.substring(peg$savedPos, peg$currPos), peg$computeLocation(peg$savedPos, peg$currPos));
				}
				function peg$computePosDetails(e) {
					var r = peg$posDetailsCache[e], p, i;
					if (r) return r;
					for (p = e - 1; !peg$posDetailsCache[p];) p--;
					for (r = peg$posDetailsCache[p], r = {
						line: r.line,
						column: r.column,
						seenCR: r.seenCR
					}; p < e;) i = input.charAt(p), i === `
` ? (r.seenCR || r.line++, r.column = 1, r.seenCR = !1) : i === "\r" || i === "\u2028" || i === "\u2029" ? (r.line++, r.column = 1, r.seenCR = !0) : (r.column++, r.seenCR = !1), p++;
					return peg$posDetailsCache[e] = r, r;
				}
				function peg$computeLocation(e, r) {
					var p = peg$computePosDetails(e), i = peg$computePosDetails(r);
					return {
						start: {
							offset: e,
							line: p.line,
							column: p.column
						},
						end: {
							offset: r,
							line: i.line,
							column: i.column
						}
					};
				}
				function peg$fail(e) {
					peg$currPos < peg$maxFailPos || (peg$currPos > peg$maxFailPos && (peg$maxFailPos = peg$currPos, peg$maxFailExpected = []), peg$maxFailExpected.push(e));
				}
				function peg$buildException(e, r, p, i) {
					function n(F) {
						var l = 1;
						for (F.sort(function(u, f) {
							return u.description < f.description ? -1 : u.description > f.description ? 1 : 0;
						}); l < F.length;) F[l - 1] === F[l] ? F.splice(l, 1) : l++;
					}
					function $(F, l) {
						function u(y) {
							function T(m) {
								return m.charCodeAt(0).toString(16).toUpperCase();
							}
							return y.replace(/\\/g, "\\\\").replace(/"/g, "\\\"").replace(/\x08/g, "\\b").replace(/\t/g, "\\t").replace(/\n/g, "\\n").replace(/\f/g, "\\f").replace(/\r/g, "\\r").replace(/[\x00-\x07\x0B\x0E\x0F]/g, function(m) {
								return "\\x0" + T(m);
							}).replace(/[\x10-\x1F\x80-\xFF]/g, function(m) {
								return "\\x" + T(m);
							}).replace(/[\u0100-\u0FFF]/g, function(m) {
								return "\\u0" + T(m);
							}).replace(/[\u1000-\uFFFF]/g, function(m) {
								return "\\u" + T(m);
							});
						}
						var f = new Array(F.length), E, L, h;
						for (h = 0; h < F.length; h++) f[h] = F[h].description;
						return E = F.length > 1 ? f.slice(0, -1).join(", ") + " or " + f[F.length - 1] : f[0], L = l ? "\"" + u(l) + "\"" : "end of input", "Expected " + E + " but " + L + " found.";
					}
					return r !== null && n(r), new peg$SyntaxError(e !== null ? e : $(r, p), r, p, i);
				}
				function peg$parseTranslationUnit() {
					var e = peg$currPos, r = peg$parseSpacing(), p, i, n, $;
					if (r !== peg$FAILED) {
						if (p = [], i = peg$parsePreprocessor(), i === peg$FAILED && (i = peg$currPos, n = peg$parsePrepMacroText(), n !== peg$FAILED ? ($ = peg$parseSpacing(), $ !== peg$FAILED ? (peg$savedPos = i, n = peg$c0(n, $), i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)), i !== peg$FAILED) for (; i !== peg$FAILED;) p.push(i), i = peg$parsePreprocessor(), i === peg$FAILED && (i = peg$currPos, n = peg$parsePrepMacroText(), n !== peg$FAILED ? ($ = peg$parseSpacing(), $ !== peg$FAILED ? (peg$savedPos = i, n = peg$c0(n, $), i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED));
						else p = peg$FAILED;
						p !== peg$FAILED ? (i = peg$parseEOT(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c1(p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parsePreprocessor() {
					var e = peg$currPos, r = peg$parsePrepDefine(), p;
					return r === peg$FAILED && (r = peg$parsePrepInclude(), r === peg$FAILED && (r = peg$parseConditionalInclusion())), r !== peg$FAILED ? (p = peg$parseSpacing(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c2(r, p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parsePrepDefine() {
					var e = peg$parsePrepFunctionMacro();
					return e === peg$FAILED && (e = peg$parsePrepSimpleMacro(), e === peg$FAILED && (e = peg$parsePrepUndef())), e;
				}
				function peg$parsePrepUndef() {
					var e = peg$currPos, r = peg$parseSHARP(), p, i;
					return r !== peg$FAILED ? (p = peg$parseUNDEF(), p !== peg$FAILED ? (i = peg$parseIdentifier(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c3(i), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parsePrepSimpleMacro() {
					var e = peg$currPos, r = peg$parseSHARP(), p, i, n;
					return r !== peg$FAILED ? (p = peg$parseDEFINE(), p !== peg$FAILED ? (i = peg$parseIdentifier(), i !== peg$FAILED ? (n = peg$parsePrepMacroText(), n === peg$FAILED && (n = null), n !== peg$FAILED ? (peg$savedPos = e, r = peg$c4(i, n), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parsePrepFunctionMacro() {
					var e = peg$currPos, r = peg$parseSHARP(), p, i, n, $;
					return r !== peg$FAILED ? (p = peg$parseDEFINE(), p !== peg$FAILED ? (i = peg$parseIdentifier(), i !== peg$FAILED ? (n = peg$parsePrepFunctionMacroArgs(), n !== peg$FAILED ? ($ = peg$parsePrepMacroText(), $ !== peg$FAILED ? (peg$savedPos = e, r = peg$c5(i, n, $), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parsePrepFunctionMacroArgs() {
					var e = peg$currPos, r = peg$parseLPAR(), p, i, n, $, F;
					if (r !== peg$FAILED) if (p = peg$parseIdentifier(), p !== peg$FAILED) {
						for (i = [], n = peg$currPos, $ = peg$parseCOMMA(), $ !== peg$FAILED ? (F = peg$parseIdentifier(), F !== peg$FAILED ? (peg$savedPos = n, $ = peg$c6(F), n = $) : (peg$currPos = n, n = peg$FAILED)) : (peg$currPos = n, n = peg$FAILED); n !== peg$FAILED;) i.push(n), n = peg$currPos, $ = peg$parseCOMMA(), $ !== peg$FAILED ? (F = peg$parseIdentifier(), F !== peg$FAILED ? (peg$savedPos = n, $ = peg$c6(F), n = $) : (peg$currPos = n, n = peg$FAILED)) : (peg$currPos = n, n = peg$FAILED);
						i !== peg$FAILED ? (n = peg$parseRPAR(), n !== peg$FAILED ? (peg$savedPos = e, r = peg$c7(p, i), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parsePrepFunctionMacroCallArgs() {
					var e = peg$currPos, r = peg$parseLPAR(), p, i, n, $, F;
					if (r !== peg$FAILED) if (p = peg$parsePrepMacroMacroCallText(), p !== peg$FAILED) {
						for (i = [], n = peg$currPos, $ = peg$parseCOMMA(), $ !== peg$FAILED ? (F = peg$parsePrepMacroMacroCallText(), F !== peg$FAILED ? (peg$savedPos = n, $ = peg$c6(F), n = $) : (peg$currPos = n, n = peg$FAILED)) : (peg$currPos = n, n = peg$FAILED); n !== peg$FAILED;) i.push(n), n = peg$currPos, $ = peg$parseCOMMA(), $ !== peg$FAILED ? (F = peg$parsePrepMacroMacroCallText(), F !== peg$FAILED ? (peg$savedPos = n, $ = peg$c6(F), n = $) : (peg$currPos = n, n = peg$FAILED)) : (peg$currPos = n, n = peg$FAILED);
						i !== peg$FAILED ? (n = peg$parseRPAR(), n !== peg$FAILED ? (peg$savedPos = e, r = peg$c7(p, i), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parsePrepMacroMacroCallText() {
					var e = peg$currPos, r = [], p = peg$currPos, i = peg$parseIdentifier(), n, $;
					if (i !== peg$FAILED ? (n = peg$parsePrepFunctionMacroCallArgs(), n !== peg$FAILED ? ($ = peg$parseInlineSpacing(), $ !== peg$FAILED ? (peg$savedPos = p, i = peg$c8(i, n, $), p = i) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED), p === peg$FAILED && (p = peg$parseIdentifier(), p === peg$FAILED && (p = peg$parseSeperatorArgs())), p !== peg$FAILED) for (; p !== peg$FAILED;) r.push(p), p = peg$currPos, i = peg$parseIdentifier(), i !== peg$FAILED ? (n = peg$parsePrepFunctionMacroCallArgs(), n !== peg$FAILED ? ($ = peg$parseInlineSpacing(), $ !== peg$FAILED ? (peg$savedPos = p, i = peg$c8(i, n, $), p = i) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED), p === peg$FAILED && (p = peg$parseIdentifier(), p === peg$FAILED && (p = peg$parseSeperatorArgs()));
					else r = peg$FAILED;
					return r !== peg$FAILED && (peg$savedPos = e, r = peg$c9(r)), e = r, e;
				}
				function peg$parsePrepMacroText() {
					var e = peg$currPos, r = [], p = peg$currPos, i = peg$parseIdentifier(), n, $;
					if (i !== peg$FAILED ? (n = peg$parsePrepFunctionMacroCallArgs(), n !== peg$FAILED ? ($ = peg$parseInlineSpacing(), $ !== peg$FAILED ? (peg$savedPos = p, i = peg$c8(i, n, $), p = i) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED), p === peg$FAILED && (p = peg$parseIdentifier(), p === peg$FAILED && (p = peg$parseSeperator())), p !== peg$FAILED) for (; p !== peg$FAILED;) r.push(p), p = peg$currPos, i = peg$parseIdentifier(), i !== peg$FAILED ? (n = peg$parsePrepFunctionMacroCallArgs(), n !== peg$FAILED ? ($ = peg$parseInlineSpacing(), $ !== peg$FAILED ? (peg$savedPos = p, i = peg$c8(i, n, $), p = i) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED), p === peg$FAILED && (p = peg$parseIdentifier(), p === peg$FAILED && (p = peg$parseSeperator()));
					else r = peg$FAILED;
					return r !== peg$FAILED && (peg$savedPos = e, r = peg$c9(r)), e = r, e;
				}
				function peg$parsePrepInclude() {
					var e = peg$parsePrepIncludeLib();
					return e === peg$FAILED && (e = peg$parsePrepIncludeLocal()), e;
				}
				function peg$parsePrepIncludeLib() {
					var e = peg$currPos, r = peg$parseSHARP(), p, i, n, $;
					return r !== peg$FAILED ? (p = peg$parseINCLUDE(), p !== peg$FAILED ? (i = peg$parseLT(), i !== peg$FAILED ? (n = peg$parseFilename(), n !== peg$FAILED ? ($ = peg$parseGT(), $ !== peg$FAILED ? (peg$savedPos = e, r = peg$c10(n), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parsePrepIncludeLocal() {
					var e = peg$currPos, r = peg$parseSHARP(), p, i, n, $;
					return r !== peg$FAILED ? (p = peg$parseINCLUDE(), p !== peg$FAILED ? (i = peg$parseQUO(), i !== peg$FAILED ? (n = peg$parseFilename(), n !== peg$FAILED ? ($ = peg$parseQUO(), $ !== peg$FAILED ? (peg$savedPos = e, r = peg$c11(n), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseFilename() {
					var e = peg$currPos, r = [], p = peg$parseIdChar();
					if (p === peg$FAILED && (peg$c12.test(input.charAt(peg$currPos)) ? (p = input.charAt(peg$currPos), peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c13))), p !== peg$FAILED) for (; p !== peg$FAILED;) r.push(p), p = peg$parseIdChar(), p === peg$FAILED && (peg$c12.test(input.charAt(peg$currPos)) ? (p = input.charAt(peg$currPos), peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c13)));
					else r = peg$FAILED;
					return r !== peg$FAILED && (peg$savedPos = e, r = peg$c14(r)), e = r, e;
				}
				function peg$parseConditionalInclusion() {
					var e = peg$parsePrepIfdef();
					return e === peg$FAILED && (e = peg$parsePrepIfndef(), e === peg$FAILED && (e = peg$parsePrepEndif(), e === peg$FAILED && (e = peg$parsePrepElse()))), e;
				}
				function peg$parsePrepIfdef() {
					var e = peg$currPos, r = peg$parseSHARP(), p, i;
					return r !== peg$FAILED ? (p = peg$parseIFDEF(), p !== peg$FAILED ? (i = peg$parseIdentifier(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c15(i), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parsePrepIfndef() {
					var e = peg$currPos, r = peg$parseSHARP(), p, i;
					return r !== peg$FAILED ? (p = peg$parseIFNDEF(), p !== peg$FAILED ? (i = peg$parseIdentifier(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c16(i), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parsePrepEndif() {
					var e = peg$currPos, r = peg$parseSHARP(), p;
					return r !== peg$FAILED ? (p = peg$parseENDIF(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c17(), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parsePrepElse() {
					var e = peg$currPos, r = peg$parseSHARP(), p;
					return r !== peg$FAILED ? (p = peg$parseELSE(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c18(), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseSHARP() {
					var e = peg$currPos, r, p;
					return input.charCodeAt(peg$currPos) === 35 ? (r = peg$c19, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c20)), r !== peg$FAILED ? (p = peg$parseInlineSpacing(), p !== peg$FAILED ? (r = [r, p], e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseDEFINE() {
					var e = peg$currPos, r, p;
					return input.substr(peg$currPos, 6) === peg$c21 ? (r = peg$c21, peg$currPos += 6) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c22)), r !== peg$FAILED ? (p = peg$parseInlineSpacing(), p !== peg$FAILED ? (r = [r, p], e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseUNDEF() {
					var e = peg$currPos, r, p;
					return input.substr(peg$currPos, 5) === peg$c23 ? (r = peg$c23, peg$currPos += 5) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c24)), r !== peg$FAILED ? (p = peg$parseInlineSpacing(), p !== peg$FAILED ? (r = [r, p], e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseINCLUDE() {
					var e = peg$currPos, r, p;
					return input.substr(peg$currPos, 7) === peg$c25 ? (r = peg$c25, peg$currPos += 7) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c26)), r !== peg$FAILED ? (p = peg$parseInlineSpacing(), p !== peg$FAILED ? (r = [r, p], e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseIFDEF() {
					var e = peg$currPos, r, p;
					return input.substr(peg$currPos, 5) === peg$c27 ? (r = peg$c27, peg$currPos += 5) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c28)), r !== peg$FAILED ? (p = peg$parseInlineSpacing(), p !== peg$FAILED ? (r = [r, p], e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseIFNDEF() {
					var e = peg$currPos, r, p;
					return input.substr(peg$currPos, 6) === peg$c29 ? (r = peg$c29, peg$currPos += 6) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c30)), r !== peg$FAILED ? (p = peg$parseInlineSpacing(), p !== peg$FAILED ? (r = [r, p], e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseENDIF() {
					var e = peg$currPos, r, p;
					return input.substr(peg$currPos, 5) === peg$c31 ? (r = peg$c31, peg$currPos += 5) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c32)), r !== peg$FAILED ? (p = peg$parseInlineSpacing(), p !== peg$FAILED ? (r = [r, p], e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseInlineSpacing() {
					var e = peg$currPos, r = [], p = peg$parseInlineWhiteSpace();
					for (p === peg$FAILED && (p = peg$parseLongComment(), p === peg$FAILED && (p = peg$parseLineComment())); p !== peg$FAILED;) r.push(p), p = peg$parseInlineWhiteSpace(), p === peg$FAILED && (p = peg$parseLongComment(), p === peg$FAILED && (p = peg$parseLineComment()));
					return r !== peg$FAILED && (peg$savedPos = e, r = peg$c35(r)), e = r, e;
				}
				function peg$parseSpacing() {
					var e = peg$currPos, r = [], p = peg$parseWhiteSpace();
					for (p === peg$FAILED && (p = peg$parseLongComment(), p === peg$FAILED && (p = peg$parseLineComment())); p !== peg$FAILED;) r.push(p), p = peg$parseWhiteSpace(), p === peg$FAILED && (p = peg$parseLongComment(), p === peg$FAILED && (p = peg$parseLineComment()));
					return r !== peg$FAILED && (peg$savedPos = e, r = peg$c35(r)), e = r, e;
				}
				function peg$parseInlineWhiteSpace() {
					var e = peg$currPos, r;
					return peg$c36.test(input.charAt(peg$currPos)) ? (r = input.charAt(peg$currPos), peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c37)), r !== peg$FAILED && (peg$savedPos = e, r = peg$c6(r)), e = r, e;
				}
				function peg$parseWhiteSpace() {
					var e = peg$currPos, r;
					return peg$c38.test(input.charAt(peg$currPos)) ? (r = input.charAt(peg$currPos), peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c39)), r !== peg$FAILED && (peg$savedPos = e, r = peg$c6(r)), e = r, e;
				}
				function peg$parseLongComment() {
					var e = peg$currPos, r, p, i, n, $;
					if (input.substr(peg$currPos, 2) === peg$c40 ? (r = peg$c40, peg$currPos += 2) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c41)), r !== peg$FAILED) {
						for (p = [], i = peg$currPos, n = peg$currPos, peg$silentFails++, input.substr(peg$currPos, 2) === peg$c42 ? ($ = peg$c42, peg$currPos += 2) : ($ = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c43)), peg$silentFails--, $ === peg$FAILED ? n = void 0 : (peg$currPos = n, n = peg$FAILED), n !== peg$FAILED ? ($ = peg$parse_(), $ !== peg$FAILED ? (n = [n, $], i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, n = peg$currPos, peg$silentFails++, input.substr(peg$currPos, 2) === peg$c42 ? ($ = peg$c42, peg$currPos += 2) : ($ = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c43)), peg$silentFails--, $ === peg$FAILED ? n = void 0 : (peg$currPos = n, n = peg$FAILED), n !== peg$FAILED ? ($ = peg$parse_(), $ !== peg$FAILED ? (n = [n, $], i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						p !== peg$FAILED ? (input.substr(peg$currPos, 2) === peg$c42 ? (i = peg$c42, peg$currPos += 2) : (i = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c43)), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c44(p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseLineComment() {
					var e = peg$currPos, r, p, i, n, $;
					if (input.substr(peg$currPos, 2) === peg$c45 ? (r = peg$c45, peg$currPos += 2) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c46)), r !== peg$FAILED) {
						for (p = [], i = peg$currPos, n = peg$currPos, peg$silentFails++, input.charCodeAt(peg$currPos) === 10 ? ($ = peg$c47, peg$currPos++) : ($ = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c48)), peg$silentFails--, $ === peg$FAILED ? n = void 0 : (peg$currPos = n, n = peg$FAILED), n !== peg$FAILED ? ($ = peg$parse_(), $ !== peg$FAILED ? (n = [n, $], i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, n = peg$currPos, peg$silentFails++, input.charCodeAt(peg$currPos) === 10 ? ($ = peg$c47, peg$currPos++) : ($ = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c48)), peg$silentFails--, $ === peg$FAILED ? n = void 0 : (peg$currPos = n, n = peg$FAILED), n !== peg$FAILED ? ($ = peg$parse_(), $ !== peg$FAILED ? (n = [n, $], i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c44(p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseAUTO() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 4) === peg$c49 ? (r = peg$c49, peg$currPos += 4) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c50)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseBREAK() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 5) === peg$c51 ? (r = peg$c51, peg$currPos += 5) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c52)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseCASE() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 4) === peg$c53 ? (r = peg$c53, peg$currPos += 4) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c54)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseCHAR() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 4) === peg$c55 ? (r = peg$c55, peg$currPos += 4) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c56)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseCONST() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 5) === peg$c57 ? (r = peg$c57, peg$currPos += 5) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c58)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseCONTINUE() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 8) === peg$c59 ? (r = peg$c59, peg$currPos += 8) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c60)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseDEFAULT() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 7) === peg$c61 ? (r = peg$c61, peg$currPos += 7) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c62)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseDOUBLE() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 6) === peg$c63 ? (r = peg$c63, peg$currPos += 6) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c64)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseDO() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 2) === peg$c65 ? (r = peg$c65, peg$currPos += 2) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c66)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseELSE() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 4) === peg$c33 ? (r = peg$c33, peg$currPos += 4) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c34)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseENUM() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 4) === peg$c67 ? (r = peg$c67, peg$currPos += 4) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c68)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseEXTERN() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 6) === peg$c69 ? (r = peg$c69, peg$currPos += 6) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c70)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseFLOAT() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 5) === peg$c71 ? (r = peg$c71, peg$currPos += 5) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c72)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseFOR() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 3) === peg$c73 ? (r = peg$c73, peg$currPos += 3) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c74)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseGOTO() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 4) === peg$c75 ? (r = peg$c75, peg$currPos += 4) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c76)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseIF() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 2) === peg$c77 ? (r = peg$c77, peg$currPos += 2) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c78)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseINT() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 3) === peg$c79 ? (r = peg$c79, peg$currPos += 3) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c80)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseINLINE() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 6) === peg$c81 ? (r = peg$c81, peg$currPos += 6) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c82)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseLONG() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 4) === peg$c83 ? (r = peg$c83, peg$currPos += 4) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c84)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseREGISTER() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 8) === peg$c85 ? (r = peg$c85, peg$currPos += 8) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c86)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseRESTRICT() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 8) === peg$c87 ? (r = peg$c87, peg$currPos += 8) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c88)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseRETURN() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 6) === peg$c89 ? (r = peg$c89, peg$currPos += 6) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c90)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseSHORT() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 5) === peg$c91 ? (r = peg$c91, peg$currPos += 5) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c92)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseSIGNED() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 6) === peg$c93 ? (r = peg$c93, peg$currPos += 6) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c94)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseSIZEOF() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 6) === peg$c95 ? (r = peg$c95, peg$currPos += 6) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c96)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseSTATIC() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 6) === peg$c97 ? (r = peg$c97, peg$currPos += 6) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c98)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseSTRUCT() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 6) === peg$c99 ? (r = peg$c99, peg$currPos += 6) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c100)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseSWITCH() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 6) === peg$c101 ? (r = peg$c101, peg$currPos += 6) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c102)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseTYPEDEF() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 7) === peg$c103 ? (r = peg$c103, peg$currPos += 7) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c104)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseUNION() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 5) === peg$c105 ? (r = peg$c105, peg$currPos += 5) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c106)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseUNSIGNED() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 8) === peg$c107 ? (r = peg$c107, peg$currPos += 8) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c108)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseVOID() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 4) === peg$c109 ? (r = peg$c109, peg$currPos += 4) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c110)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseVOLATILE() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 8) === peg$c111 ? (r = peg$c111, peg$currPos += 8) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c112)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseWHILE() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 5) === peg$c113 ? (r = peg$c113, peg$currPos += 5) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c114)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseBOOL() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 5) === peg$c115 ? (r = peg$c115, peg$currPos += 5) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c116)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseCOMPLEX() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 8) === peg$c117 ? (r = peg$c117, peg$currPos += 8) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c118)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseSTDCALL() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 8) === peg$c119 ? (r = peg$c119, peg$currPos += 8) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c120)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseDECLSPEC() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 10) === peg$c121 ? (r = peg$c121, peg$currPos += 10) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c122)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseATTRIBUTE() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 13) === peg$c123 ? (r = peg$c123, peg$currPos += 13) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c124)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseNAMESPACE() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 9) === peg$c125 ? (r = peg$c125, peg$currPos += 9) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c126)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseUSING() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 5) === peg$c127 ? (r = peg$c127, peg$currPos += 5) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c128)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseTRUE() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 4) === peg$c129 ? (r = peg$c129, peg$currPos += 4) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c130)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseFALSE() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 5) === peg$c131 ? (r = peg$c131, peg$currPos += 5) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c132)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseKeyword() {
					var e = peg$currPos, r, p, i;
					return input.substr(peg$currPos, 4) === peg$c49 ? (r = peg$c49, peg$currPos += 4) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c50)), r === peg$FAILED && (input.substr(peg$currPos, 5) === peg$c51 ? (r = peg$c51, peg$currPos += 5) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c52)), r === peg$FAILED && (input.substr(peg$currPos, 4) === peg$c53 ? (r = peg$c53, peg$currPos += 4) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c54)), r === peg$FAILED && (input.substr(peg$currPos, 4) === peg$c55 ? (r = peg$c55, peg$currPos += 4) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c56)), r === peg$FAILED && (input.substr(peg$currPos, 5) === peg$c57 ? (r = peg$c57, peg$currPos += 5) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c58)), r === peg$FAILED && (input.substr(peg$currPos, 8) === peg$c59 ? (r = peg$c59, peg$currPos += 8) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c60)), r === peg$FAILED && (input.substr(peg$currPos, 7) === peg$c61 ? (r = peg$c61, peg$currPos += 7) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c62)), r === peg$FAILED && (input.substr(peg$currPos, 6) === peg$c63 ? (r = peg$c63, peg$currPos += 6) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c64)), r === peg$FAILED && (input.substr(peg$currPos, 2) === peg$c65 ? (r = peg$c65, peg$currPos += 2) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c66)), r === peg$FAILED && (input.substr(peg$currPos, 4) === peg$c33 ? (r = peg$c33, peg$currPos += 4) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c34)), r === peg$FAILED && (input.substr(peg$currPos, 4) === peg$c67 ? (r = peg$c67, peg$currPos += 4) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c68)), r === peg$FAILED && (input.substr(peg$currPos, 6) === peg$c69 ? (r = peg$c69, peg$currPos += 6) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c70)), r === peg$FAILED && (input.substr(peg$currPos, 5) === peg$c71 ? (r = peg$c71, peg$currPos += 5) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c72)), r === peg$FAILED && (input.substr(peg$currPos, 3) === peg$c73 ? (r = peg$c73, peg$currPos += 3) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c74)), r === peg$FAILED && (input.substr(peg$currPos, 4) === peg$c75 ? (r = peg$c75, peg$currPos += 4) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c76)), r === peg$FAILED && (input.substr(peg$currPos, 2) === peg$c77 ? (r = peg$c77, peg$currPos += 2) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c78)), r === peg$FAILED && (input.substr(peg$currPos, 3) === peg$c79 ? (r = peg$c79, peg$currPos += 3) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c80)), r === peg$FAILED && (input.substr(peg$currPos, 6) === peg$c81 ? (r = peg$c81, peg$currPos += 6) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c82)), r === peg$FAILED && (input.substr(peg$currPos, 4) === peg$c83 ? (r = peg$c83, peg$currPos += 4) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c84)), r === peg$FAILED && (input.substr(peg$currPos, 8) === peg$c85 ? (r = peg$c85, peg$currPos += 8) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c86)), r === peg$FAILED && (input.substr(peg$currPos, 8) === peg$c87 ? (r = peg$c87, peg$currPos += 8) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c88)), r === peg$FAILED && (input.substr(peg$currPos, 6) === peg$c89 ? (r = peg$c89, peg$currPos += 6) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c90)), r === peg$FAILED && (input.substr(peg$currPos, 5) === peg$c91 ? (r = peg$c91, peg$currPos += 5) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c92)), r === peg$FAILED && (input.substr(peg$currPos, 6) === peg$c93 ? (r = peg$c93, peg$currPos += 6) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c94)), r === peg$FAILED && (input.substr(peg$currPos, 6) === peg$c95 ? (r = peg$c95, peg$currPos += 6) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c96)), r === peg$FAILED && (input.substr(peg$currPos, 6) === peg$c97 ? (r = peg$c97, peg$currPos += 6) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c98)), r === peg$FAILED && (input.substr(peg$currPos, 6) === peg$c99 ? (r = peg$c99, peg$currPos += 6) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c100)), r === peg$FAILED && (input.substr(peg$currPos, 6) === peg$c101 ? (r = peg$c101, peg$currPos += 6) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c102)), r === peg$FAILED && (input.substr(peg$currPos, 7) === peg$c103 ? (r = peg$c103, peg$currPos += 7) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c104)), r === peg$FAILED && (input.substr(peg$currPos, 5) === peg$c105 ? (r = peg$c105, peg$currPos += 5) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c106)), r === peg$FAILED && (input.substr(peg$currPos, 8) === peg$c107 ? (r = peg$c107, peg$currPos += 8) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c108)), r === peg$FAILED && (input.substr(peg$currPos, 4) === peg$c109 ? (r = peg$c109, peg$currPos += 4) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c110)), r === peg$FAILED && (input.substr(peg$currPos, 8) === peg$c111 ? (r = peg$c111, peg$currPos += 8) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c112)), r === peg$FAILED && (input.substr(peg$currPos, 5) === peg$c113 ? (r = peg$c113, peg$currPos += 5) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c114)), r === peg$FAILED && (input.substr(peg$currPos, 5) === peg$c115 ? (r = peg$c115, peg$currPos += 5) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c116)), r === peg$FAILED && (input.substr(peg$currPos, 8) === peg$c117 ? (r = peg$c117, peg$currPos += 8) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c118)), r === peg$FAILED && (input.substr(peg$currPos, 10) === peg$c133 ? (r = peg$c133, peg$currPos += 10) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c134)), r === peg$FAILED && (input.substr(peg$currPos, 8) === peg$c119 ? (r = peg$c119, peg$currPos += 8) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c120)), r === peg$FAILED && (input.substr(peg$currPos, 10) === peg$c121 ? (r = peg$c121, peg$currPos += 10) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c122)), r === peg$FAILED && (input.substr(peg$currPos, 13) === peg$c123 ? (r = peg$c123, peg$currPos += 13) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c124))))))))))))))))))))))))))))))))))))))))), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, i = peg$parseIdChar(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseIdentifier() {
					var e = peg$currPos, r = peg$currPos, p, i, n;
					if (peg$silentFails++, p = peg$parseKeyword(), peg$silentFails--, p === peg$FAILED ? r = void 0 : (peg$currPos = r, r = peg$FAILED), r !== peg$FAILED) if (p = peg$parseIdNondigit(), p !== peg$FAILED) {
						for (i = [], n = peg$parseIdChar(); n !== peg$FAILED;) i.push(n), n = peg$parseIdChar();
						i !== peg$FAILED ? (n = peg$parseInlineSpacing(), n !== peg$FAILED ? (peg$savedPos = e, r = peg$c135(p, i, n), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseSeperatorArgs() {
					var e = peg$currPos, r = peg$parseKeyword(), p, i, n;
					return r === peg$FAILED && (r = peg$currPos, p = peg$currPos, peg$silentFails++, i = peg$parseIdNondigit(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$currPos, peg$silentFails++, peg$c136.test(input.charAt(peg$currPos)) ? (n = input.charAt(peg$currPos), peg$currPos++) : (n = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c137)), peg$silentFails--, n === peg$FAILED ? i = void 0 : (peg$currPos = i, i = peg$FAILED), i !== peg$FAILED ? (n = peg$parse_(), n !== peg$FAILED ? (peg$savedPos = r, p = peg$c6(n), r = p) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED)), r !== peg$FAILED ? (p = peg$parseInlineSpacing(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c138(r, p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseSeperator() {
					var e = peg$currPos, r = peg$parseKeyword(), p, i, n;
					return r === peg$FAILED && (r = peg$parseConstant(), r === peg$FAILED && (r = peg$parseStringLiteral(), r === peg$FAILED && (r = peg$currPos, p = peg$currPos, peg$silentFails++, i = peg$parseIdNondigit(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$currPos, peg$silentFails++, peg$c139.test(input.charAt(peg$currPos)) ? (n = input.charAt(peg$currPos), peg$currPos++) : (n = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c140)), peg$silentFails--, n === peg$FAILED ? i = void 0 : (peg$currPos = i, i = peg$FAILED), i !== peg$FAILED ? (n = peg$parse_(), n !== peg$FAILED ? (peg$savedPos = r, p = peg$c6(n), r = p) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED)))), r !== peg$FAILED ? (p = peg$parseInlineSpacing(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c141(r, p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseIdNondigit() {
					var e;
					return peg$c142.test(input.charAt(peg$currPos)) ? (e = input.charAt(peg$currPos), peg$currPos++) : (e = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c143)), e === peg$FAILED && (peg$c144.test(input.charAt(peg$currPos)) ? (e = input.charAt(peg$currPos), peg$currPos++) : (e = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c145)), e === peg$FAILED && (peg$c146.test(input.charAt(peg$currPos)) ? (e = input.charAt(peg$currPos), peg$currPos++) : (e = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c147)), e === peg$FAILED && (e = peg$parseUniversalCharacter()))), e;
				}
				function peg$parseIdChar() {
					var e;
					return peg$c142.test(input.charAt(peg$currPos)) ? (e = input.charAt(peg$currPos), peg$currPos++) : (e = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c143)), e === peg$FAILED && (peg$c144.test(input.charAt(peg$currPos)) ? (e = input.charAt(peg$currPos), peg$currPos++) : (e = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c145)), e === peg$FAILED && (peg$c148.test(input.charAt(peg$currPos)) ? (e = input.charAt(peg$currPos), peg$currPos++) : (e = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c149)), e === peg$FAILED && (peg$c146.test(input.charAt(peg$currPos)) ? (e = input.charAt(peg$currPos), peg$currPos++) : (e = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c147)), e === peg$FAILED && (e = peg$parseUniversalCharacter())))), e;
				}
				function peg$parseUniversalCharacter() {
					var e = peg$currPos, r, p;
					return input.substr(peg$currPos, 2) === peg$c150 ? (r = peg$c150, peg$currPos += 2) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c151)), r !== peg$FAILED ? (p = peg$parseHexQuad(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c152(p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e === peg$FAILED && (e = peg$currPos, input.substr(peg$currPos, 2) === peg$c153 ? (r = peg$c153, peg$currPos += 2) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c154)), r !== peg$FAILED ? (p = peg$parseHexOcto(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c152(p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)), e;
				}
				function peg$parseHexOcto() {
					var e = peg$currPos, r = peg$currPos, p = peg$parseHexDigit(), i, n, $, F, l, u, f;
					return p !== peg$FAILED ? (i = peg$parseHexDigit(), i !== peg$FAILED ? (n = peg$parseHexDigit(), n !== peg$FAILED ? ($ = peg$parseHexDigit(), $ !== peg$FAILED ? (F = peg$parseHexDigit(), F !== peg$FAILED ? (l = peg$parseHexDigit(), l !== peg$FAILED ? (u = peg$parseHexDigit(), u !== peg$FAILED ? (f = peg$parseHexDigit(), f !== peg$FAILED ? (p = [
						p,
						i,
						n,
						$,
						F,
						l,
						u,
						f
					], r = p) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED), r !== peg$FAILED && (peg$savedPos = e, r = peg$c155(r)), e = r, e;
				}
				function peg$parseHexQuad() {
					var e = peg$currPos, r = peg$currPos, p = peg$parseHexDigit(), i, n, $;
					return p !== peg$FAILED ? (i = peg$parseHexDigit(), i !== peg$FAILED ? (n = peg$parseHexDigit(), n !== peg$FAILED ? ($ = peg$parseHexDigit(), $ !== peg$FAILED ? (p = [
						p,
						i,
						n,
						$
					], r = p) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED), r !== peg$FAILED && (peg$savedPos = e, r = peg$c155(r)), e = r, e;
				}
				function peg$parseConstant() {
					var e = peg$currPos, r = peg$parseFloatConstant();
					return r === peg$FAILED && (r = peg$parseIntegerConstant(), r === peg$FAILED && (r = peg$parseEnumerationConstant(), r === peg$FAILED && (r = peg$parseCharacterConstant(), r === peg$FAILED && (r = peg$parseBooleanConstant())))), r !== peg$FAILED && (peg$savedPos = e, r = peg$c6(r)), e = r, e;
				}
				function peg$parseBooleanConstant() {
					var e = peg$currPos, r = peg$parseTRUE();
					return r === peg$FAILED && (r = peg$parseFALSE()), r !== peg$FAILED && (peg$savedPos = e, r = peg$c160(r)), e = r, e;
				}
				function peg$parseIntegerConstant() {
					var e = peg$currPos, r = peg$parseBinaryConstant(), p;
					return r === peg$FAILED && (r = peg$parseDecimalConstant(), r === peg$FAILED && (r = peg$parseHexConstant(), r === peg$FAILED && (r = peg$parseOctalConstant()))), r !== peg$FAILED ? (p = peg$parseIntegerSuffix(), p === peg$FAILED && (p = null), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c161(r, p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseDecimalConstant() {
					var e = peg$currPos, r, p, i;
					if (peg$c162.test(input.charAt(peg$currPos)) ? (r = input.charAt(peg$currPos), peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c163)), r !== peg$FAILED) {
						for (p = [], peg$c148.test(input.charAt(peg$currPos)) ? (i = input.charAt(peg$currPos), peg$currPos++) : (i = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c149)); i !== peg$FAILED;) p.push(i), peg$c148.test(input.charAt(peg$currPos)) ? (i = input.charAt(peg$currPos), peg$currPos++) : (i = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c149));
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c164(r, p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseOctalConstant() {
					var e = peg$currPos, r, p, i;
					if (input.charCodeAt(peg$currPos) === 48 ? (r = peg$c165, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c166)), r !== peg$FAILED) {
						for (p = [], peg$c167.test(input.charAt(peg$currPos)) ? (i = input.charAt(peg$currPos), peg$currPos++) : (i = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c168)); i !== peg$FAILED;) p.push(i), peg$c167.test(input.charAt(peg$currPos)) ? (i = input.charAt(peg$currPos), peg$currPos++) : (i = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c168));
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c169(p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseHexConstant() {
					var e = peg$currPos, r = peg$parseHexPrefix(), p, i;
					if (r !== peg$FAILED) {
						if (p = [], i = peg$parseHexDigit(), i !== peg$FAILED) for (; i !== peg$FAILED;) p.push(i), i = peg$parseHexDigit();
						else p = peg$FAILED;
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c170(p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseHexPrefix() {
					var e;
					return input.substr(peg$currPos, 2) === peg$c171 ? (e = peg$c171, peg$currPos += 2) : (e = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c172)), e === peg$FAILED && (input.substr(peg$currPos, 2) === peg$c173 ? (e = peg$c173, peg$currPos += 2) : (e = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c174))), e;
				}
				function peg$parseHexDigit() {
					var e;
					return peg$c156.test(input.charAt(peg$currPos)) ? (e = input.charAt(peg$currPos), peg$currPos++) : (e = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c157)), e === peg$FAILED && (peg$c158.test(input.charAt(peg$currPos)) ? (e = input.charAt(peg$currPos), peg$currPos++) : (e = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c159)), e === peg$FAILED && (peg$c148.test(input.charAt(peg$currPos)) ? (e = input.charAt(peg$currPos), peg$currPos++) : (e = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c149)))), e;
				}
				function peg$parseBinaryPrefix() {
					var e;
					return input.substr(peg$currPos, 2) === peg$c175 ? (e = peg$c175, peg$currPos += 2) : (e = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c176)), e;
				}
				function peg$parseBinaryDigit() {
					var e;
					return peg$c177.test(input.charAt(peg$currPos)) ? (e = input.charAt(peg$currPos), peg$currPos++) : (e = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c178)), e;
				}
				function peg$parseBinaryConstant() {
					var e = peg$currPos, r = peg$parseBinaryPrefix(), p, i;
					if (r !== peg$FAILED) {
						if (p = [], i = peg$parseBinaryDigit(), i !== peg$FAILED) for (; i !== peg$FAILED;) p.push(i), i = peg$parseBinaryDigit();
						else p = peg$FAILED;
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c179(p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseIntegerSuffix() {
					var e = peg$currPos, r, p;
					return peg$c180.test(input.charAt(peg$currPos)) ? (r = input.charAt(peg$currPos), peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c181)), r !== peg$FAILED ? (p = peg$parseLsuffix(), p === peg$FAILED && (p = null), p !== peg$FAILED ? (r = [r, p], e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e === peg$FAILED && (e = peg$currPos, r = peg$parseLsuffix(), r !== peg$FAILED ? (peg$c180.test(input.charAt(peg$currPos)) ? (p = input.charAt(peg$currPos), peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c181)), p === peg$FAILED && (p = null), p !== peg$FAILED ? (r = [r, p], e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)), e;
				}
				function peg$parseLsuffix() {
					var e;
					return input.substr(peg$currPos, 2) === peg$c182 ? (e = peg$c182, peg$currPos += 2) : (e = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c183)), e === peg$FAILED && (input.substr(peg$currPos, 2) === peg$c184 ? (e = peg$c184, peg$currPos += 2) : (e = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c185)), e === peg$FAILED && (peg$c186.test(input.charAt(peg$currPos)) ? (e = input.charAt(peg$currPos), peg$currPos++) : (e = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c187)))), e;
				}
				function peg$parseFloatConstant() {
					var e = peg$currPos, r = peg$parseDecimalFloatConstant(), p, i;
					return r === peg$FAILED && (r = peg$parseHexFloatConstant()), r !== peg$FAILED ? (p = peg$parseFloatSuffix(), p === peg$FAILED && (p = null), p !== peg$FAILED ? (i = peg$parseSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c188(r, p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseDecimalFloatConstant() {
					var e = peg$currPos, r = peg$parseFraction(), p;
					if (r !== peg$FAILED ? (p = peg$parseExponent(), p === peg$FAILED && (p = null), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c189(r, p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e === peg$FAILED) {
						if (e = peg$currPos, r = [], peg$c148.test(input.charAt(peg$currPos)) ? (p = input.charAt(peg$currPos), peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c149)), p !== peg$FAILED) for (; p !== peg$FAILED;) r.push(p), peg$c148.test(input.charAt(peg$currPos)) ? (p = input.charAt(peg$currPos), peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c149));
						else r = peg$FAILED;
						r !== peg$FAILED ? (p = peg$parseExponent(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c190(r, p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED);
					}
					return e;
				}
				function peg$parseHexFloatConstant() {
					var e = peg$currPos, r = peg$parseHexPrefix(), p, i;
					if (r !== peg$FAILED ? (p = peg$parseHexFraction(), p !== peg$FAILED ? (i = peg$parseBinaryExponent(), i === peg$FAILED && (i = null), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c191(r, p, i), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e === peg$FAILED) if (e = peg$currPos, r = peg$parseHexPrefix(), r !== peg$FAILED) {
						if (p = [], i = peg$parseHexDigit(), i !== peg$FAILED) for (; i !== peg$FAILED;) p.push(i), i = peg$parseHexDigit();
						else p = peg$FAILED;
						p !== peg$FAILED ? (i = peg$parseBinaryExponent(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c192(r, p, i), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseFraction() {
					var e = peg$currPos, r = [], p, i, n;
					for (peg$c148.test(input.charAt(peg$currPos)) ? (p = input.charAt(peg$currPos), peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c149)); p !== peg$FAILED;) r.push(p), peg$c148.test(input.charAt(peg$currPos)) ? (p = input.charAt(peg$currPos), peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c149));
					if (r !== peg$FAILED) if (input.charCodeAt(peg$currPos) === 46 ? (p = peg$c193, peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c194)), p !== peg$FAILED) {
						if (i = [], peg$c148.test(input.charAt(peg$currPos)) ? (n = input.charAt(peg$currPos), peg$currPos++) : (n = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c149)), n !== peg$FAILED) for (; n !== peg$FAILED;) i.push(n), peg$c148.test(input.charAt(peg$currPos)) ? (n = input.charAt(peg$currPos), peg$currPos++) : (n = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c149));
						else i = peg$FAILED;
						i !== peg$FAILED ? (peg$savedPos = e, r = peg$c195(r, i), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					else peg$currPos = e, e = peg$FAILED;
					if (e === peg$FAILED) {
						if (e = peg$currPos, r = [], peg$c148.test(input.charAt(peg$currPos)) ? (p = input.charAt(peg$currPos), peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c149)), p !== peg$FAILED) for (; p !== peg$FAILED;) r.push(p), peg$c148.test(input.charAt(peg$currPos)) ? (p = input.charAt(peg$currPos), peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c149));
						else r = peg$FAILED;
						r !== peg$FAILED ? (input.charCodeAt(peg$currPos) === 46 ? (p = peg$c193, peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c194)), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c14(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED);
					}
					return e;
				}
				function peg$parseHexFraction() {
					for (var e = peg$currPos, r = [], p = peg$parseHexDigit(), i, n; p !== peg$FAILED;) r.push(p), p = peg$parseHexDigit();
					if (r !== peg$FAILED) if (input.charCodeAt(peg$currPos) === 46 ? (p = peg$c193, peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c194)), p !== peg$FAILED) {
						if (i = [], n = peg$parseHexDigit(), n !== peg$FAILED) for (; n !== peg$FAILED;) i.push(n), n = peg$parseHexDigit();
						else i = peg$FAILED;
						i !== peg$FAILED ? (peg$savedPos = e, r = peg$c195(r, i), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					else peg$currPos = e, e = peg$FAILED;
					if (e === peg$FAILED) {
						if (e = peg$currPos, r = [], p = peg$parseHexDigit(), p !== peg$FAILED) for (; p !== peg$FAILED;) r.push(p), p = peg$parseHexDigit();
						else r = peg$FAILED;
						r !== peg$FAILED ? (input.charCodeAt(peg$currPos) === 46 ? (p = peg$c193, peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c194)), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c196(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED);
					}
					return e;
				}
				function peg$parseExponent() {
					var e = peg$currPos, r, p, i, n;
					if (peg$c197.test(input.charAt(peg$currPos)) ? (r = input.charAt(peg$currPos), peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c198)), r !== peg$FAILED) if (peg$c199.test(input.charAt(peg$currPos)) ? (p = input.charAt(peg$currPos), peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c200)), p === peg$FAILED && (p = null), p !== peg$FAILED) {
						if (i = [], peg$c148.test(input.charAt(peg$currPos)) ? (n = input.charAt(peg$currPos), peg$currPos++) : (n = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c149)), n !== peg$FAILED) for (; n !== peg$FAILED;) i.push(n), peg$c148.test(input.charAt(peg$currPos)) ? (n = input.charAt(peg$currPos), peg$currPos++) : (n = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c149));
						else i = peg$FAILED;
						i !== peg$FAILED ? (peg$savedPos = e, r = peg$c201(r, p, i), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseBinaryExponent() {
					var e = peg$currPos, r, p, i, n;
					if (peg$c202.test(input.charAt(peg$currPos)) ? (r = input.charAt(peg$currPos), peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c203)), r !== peg$FAILED) if (peg$c199.test(input.charAt(peg$currPos)) ? (p = input.charAt(peg$currPos), peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c200)), p === peg$FAILED && (p = null), p !== peg$FAILED) {
						if (i = [], peg$c148.test(input.charAt(peg$currPos)) ? (n = input.charAt(peg$currPos), peg$currPos++) : (n = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c149)), n !== peg$FAILED) for (; n !== peg$FAILED;) i.push(n), peg$c148.test(input.charAt(peg$currPos)) ? (n = input.charAt(peg$currPos), peg$currPos++) : (n = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c149));
						else i = peg$FAILED;
						i !== peg$FAILED ? (peg$savedPos = e, r = peg$c204(r, i), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseFloatSuffix() {
					var e = peg$currPos, r;
					return peg$c205.test(input.charAt(peg$currPos)) ? (r = input.charAt(peg$currPos), peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c206)), r !== peg$FAILED && (peg$savedPos = e, r = peg$c6(r)), e = r, e;
				}
				function peg$parseEnumerationConstant() {
					var e = peg$currPos, r = peg$parseIdentifier();
					return r !== peg$FAILED && (peg$savedPos = e, r = peg$c207(r)), e = r, e;
				}
				function peg$parseCharacterConstant() {
					var e = peg$currPos, r, p, i, n, $;
					if (input.charCodeAt(peg$currPos) === 76 ? (r = peg$c208, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c209)), r === peg$FAILED && (r = null), r !== peg$FAILED) if (input.charCodeAt(peg$currPos) === 39 ? (p = peg$c210, peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c211)), p !== peg$FAILED) {
						for (i = [], n = peg$parseChar(); n !== peg$FAILED;) i.push(n), n = peg$parseChar();
						i !== peg$FAILED ? (input.charCodeAt(peg$currPos) === 39 ? (n = peg$c210, peg$currPos++) : (n = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c211)), n !== peg$FAILED ? ($ = peg$parseSpacing(), $ !== peg$FAILED ? (peg$savedPos = e, r = peg$c212(i), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseChar() {
					var e = peg$currPos, r = peg$parseEscape(), p;
					return r !== peg$FAILED && (peg$savedPos = e, r = peg$c6(r)), e = r, e === peg$FAILED && (e = peg$currPos, r = peg$currPos, peg$silentFails++, peg$c213.test(input.charAt(peg$currPos)) ? (p = input.charAt(peg$currPos), peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c214)), peg$silentFails--, p === peg$FAILED ? r = void 0 : (peg$currPos = r, r = peg$FAILED), r !== peg$FAILED ? (p = peg$parse_(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)), e;
				}
				function peg$parseEscape() {
					var e = peg$currPos, r = peg$parseSimpleEscape();
					return r === peg$FAILED && (r = peg$parseOctalEscape(), r === peg$FAILED && (r = peg$parseHexEscape(), r === peg$FAILED && (r = peg$parseUniversalCharacter()))), r !== peg$FAILED && (peg$savedPos = e, r = peg$c6(r)), e = r, e;
				}
				function peg$parseSimpleEscape() {
					var e = peg$currPos, r, p;
					return input.charCodeAt(peg$currPos) === 92 ? (r = peg$c215, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c216)), r !== peg$FAILED ? (peg$c217.test(input.charAt(peg$currPos)) ? (p = input.charAt(peg$currPos), peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c218)), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c219(r, p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseOctalEscape() {
					var e = peg$currPos, r, p, i, n;
					return input.charCodeAt(peg$currPos) === 92 ? (r = peg$c215, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c216)), r !== peg$FAILED ? (peg$c167.test(input.charAt(peg$currPos)) ? (p = input.charAt(peg$currPos), peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c168)), p !== peg$FAILED ? (peg$c167.test(input.charAt(peg$currPos)) ? (i = input.charAt(peg$currPos), peg$currPos++) : (i = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c168)), i === peg$FAILED && (i = null), i !== peg$FAILED ? (peg$c167.test(input.charAt(peg$currPos)) ? (n = input.charAt(peg$currPos), peg$currPos++) : (n = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c168)), n === peg$FAILED && (n = null), n !== peg$FAILED ? (peg$savedPos = e, r = peg$c220(r, p, i, n), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseHexEscape() {
					var e = peg$currPos, r, p, i;
					if (input.substr(peg$currPos, 2) === peg$c221 ? (r = peg$c221, peg$currPos += 2) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c222)), r !== peg$FAILED) {
						if (p = [], i = peg$parseHexDigit(), i !== peg$FAILED) for (; i !== peg$FAILED;) p.push(i), i = peg$parseHexDigit();
						else p = peg$FAILED;
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c223(r, p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseStringLiteral() {
					var e = peg$currPos, r, p;
					return input.charCodeAt(peg$currPos) === 76 ? (r = peg$c208, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c209)), r === peg$FAILED && (input.substr(peg$currPos, 2) === peg$c224 ? (r = peg$c224, peg$currPos += 2) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c225)), r === peg$FAILED && (input.charCodeAt(peg$currPos) === 117 ? (r = peg$c226, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c227)), r === peg$FAILED && (input.charCodeAt(peg$currPos) === 85 ? (r = peg$c228, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c229))))), r === peg$FAILED && (r = null), r !== peg$FAILED ? (p = peg$parseRawStringLiteral(), p === peg$FAILED && (p = peg$parseEscapedStringLiteral()), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c230(r, p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseRawStringLiteral() {
					var e = peg$currPos, r, p, i, n, $, F, l;
					if (input.charCodeAt(peg$currPos) === 82 ? (r = peg$c231, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c232)), r !== peg$FAILED) {
						if (p = [], i = peg$currPos, peg$c233.test(input.charAt(peg$currPos)) ? (n = input.charAt(peg$currPos), peg$currPos++) : (n = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c234)), n !== peg$FAILED) {
							for ($ = [], F = peg$parseRawStringChar(); F !== peg$FAILED;) $.push(F), F = peg$parseRawStringChar();
							$ !== peg$FAILED ? (peg$c233.test(input.charAt(peg$currPos)) ? (F = input.charAt(peg$currPos), peg$currPos++) : (F = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c234)), F !== peg$FAILED ? (l = peg$parseSpacing(), l !== peg$FAILED ? (peg$savedPos = i, n = peg$c14($), i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						} else peg$currPos = i, i = peg$FAILED;
						if (i !== peg$FAILED) for (; i !== peg$FAILED;) if (p.push(i), i = peg$currPos, peg$c233.test(input.charAt(peg$currPos)) ? (n = input.charAt(peg$currPos), peg$currPos++) : (n = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c234)), n !== peg$FAILED) {
							for ($ = [], F = peg$parseRawStringChar(); F !== peg$FAILED;) $.push(F), F = peg$parseRawStringChar();
							$ !== peg$FAILED ? (peg$c233.test(input.charAt(peg$currPos)) ? (F = input.charAt(peg$currPos), peg$currPos++) : (F = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c234)), F !== peg$FAILED ? (l = peg$parseSpacing(), l !== peg$FAILED ? (peg$savedPos = i, n = peg$c14($), i = n) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						} else peg$currPos = i, i = peg$FAILED;
						else p = peg$FAILED;
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c235(p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseEscapedStringLiteral() {
					var e = peg$currPos, r = [], p = peg$currPos, i, n, $, F;
					if (peg$c233.test(input.charAt(peg$currPos)) ? (i = input.charAt(peg$currPos), peg$currPos++) : (i = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c234)), i !== peg$FAILED) {
						for (n = [], $ = peg$parseStringChar(); $ !== peg$FAILED;) n.push($), $ = peg$parseStringChar();
						n !== peg$FAILED ? (peg$c233.test(input.charAt(peg$currPos)) ? ($ = input.charAt(peg$currPos), peg$currPos++) : ($ = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c234)), $ !== peg$FAILED ? (F = peg$parseSpacing(), F !== peg$FAILED ? (peg$savedPos = p, i = peg$c14(n), p = i) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED);
					} else peg$currPos = p, p = peg$FAILED;
					if (p !== peg$FAILED) for (; p !== peg$FAILED;) if (r.push(p), p = peg$currPos, peg$c233.test(input.charAt(peg$currPos)) ? (i = input.charAt(peg$currPos), peg$currPos++) : (i = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c234)), i !== peg$FAILED) {
						for (n = [], $ = peg$parseStringChar(); $ !== peg$FAILED;) n.push($), $ = peg$parseStringChar();
						n !== peg$FAILED ? (peg$c233.test(input.charAt(peg$currPos)) ? ($ = input.charAt(peg$currPos), peg$currPos++) : ($ = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c234)), $ !== peg$FAILED ? (F = peg$parseSpacing(), F !== peg$FAILED ? (peg$savedPos = p, i = peg$c14(n), p = i) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED);
					} else peg$currPos = p, p = peg$FAILED;
					else r = peg$FAILED;
					return r !== peg$FAILED && (peg$savedPos = e, r = peg$c235(r)), e = r, e;
				}
				function peg$parseRawStringChar() {
					var e = peg$currPos, r = peg$currPos, p;
					return peg$silentFails++, peg$c236.test(input.charAt(peg$currPos)) ? (p = input.charAt(peg$currPos), peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c237)), peg$silentFails--, p === peg$FAILED ? r = void 0 : (peg$currPos = r, r = peg$FAILED), r !== peg$FAILED ? (p = peg$parse_(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseStringChar() {
					var e = peg$parseEscape(), r, p;
					return e === peg$FAILED && (e = peg$currPos, r = peg$currPos, peg$silentFails++, peg$c238.test(input.charAt(peg$currPos)) ? (p = input.charAt(peg$currPos), peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c239)), peg$silentFails--, p === peg$FAILED ? r = void 0 : (peg$currPos = r, r = peg$FAILED), r !== peg$FAILED ? (p = peg$parse_(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)), e;
				}
				function peg$parseLPAR() {
					var e = peg$currPos, r, p;
					return input.charCodeAt(peg$currPos) === 40 ? (r = peg$c240, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c241)), r !== peg$FAILED ? (p = peg$parseInlineSpacing(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseRPAR() {
					var e = peg$currPos, r, p;
					return input.charCodeAt(peg$currPos) === 41 ? (r = peg$c242, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c243)), r !== peg$FAILED ? (p = peg$parseInlineSpacing(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseCOMMA() {
					var e = peg$currPos, r, p;
					return input.charCodeAt(peg$currPos) === 44 ? (r = peg$c244, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c245)), r !== peg$FAILED ? (p = peg$parseInlineSpacing(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseLT() {
					var e = peg$currPos, r, p, i;
					return input.charCodeAt(peg$currPos) === 60 ? (r = peg$c246, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c247)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, peg$c248.test(input.charAt(peg$currPos)) ? (i = input.charAt(peg$currPos), peg$currPos++) : (i = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c249)), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseInlineSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseGT() {
					var e = peg$currPos, r, p, i;
					return input.charCodeAt(peg$currPos) === 62 ? (r = peg$c250, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c251)), r !== peg$FAILED ? (p = peg$currPos, peg$silentFails++, peg$c248.test(input.charAt(peg$currPos)) ? (i = input.charAt(peg$currPos), peg$currPos++) : (i = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c249)), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$parseInlineSpacing(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseQUO() {
					var e = peg$currPos, r, p;
					return input.charCodeAt(peg$currPos) === 34 ? (r = peg$c252, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c253)), r !== peg$FAILED ? (p = peg$parseInlineSpacing(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(r), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseEOT() {
					var e = peg$currPos, r;
					return peg$silentFails++, r = peg$parse_(), peg$silentFails--, r === peg$FAILED ? e = void 0 : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parse_() {
					var e;
					return input.length > peg$currPos ? (e = input.charAt(peg$currPos), peg$currPos++) : (e = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c254)), e;
				}
				function addPositionInfo(e) {
					var r = peg$computePosDetails(peg$currPos);
					return e.eLine = r.line, e.eColumn = r.column, e.eOffset = peg$currPos, r = peg$computePosDetails(peg$savedPos), e.sLine = r.line, e.sColumn = r.column, e.sOffset = peg$savedPos, e;
				}
				function handleConstant(e, r) {
					return r.eOffset == null ? r : e.substring(r.sOffset, r.eOffset);
				}
				if (peg$result = peg$startRuleFunction(), peg$result !== peg$FAILED && peg$currPos === input.length) return peg$result;
				throw peg$result !== peg$FAILED && peg$currPos < input.length && peg$fail({
					type: "end",
					description: "end of input"
				}), peg$buildException(null, peg$maxFailExpected, peg$maxFailPos < input.length ? input.charAt(peg$maxFailPos) : null, peg$maxFailPos < input.length ? peg$computeLocation(peg$maxFailPos, peg$maxFailPos + 1) : peg$computeLocation(peg$maxFailPos, peg$maxFailPos));
			}
			return {
				SyntaxError: peg$SyntaxError,
				parse: peg$parse
			};
		})();
	})), require_PEGUtil = __commonJSMin(((e, r) => {
		(function(p, i, n) {
			typeof r == "object" && typeof r.exports == "object" ? r.exports = n(p) : typeof define == "function" && typeof define.amd < "u" ? define(i, function() {
				return n(p);
			}) : p[i] = n(p);
		})(typeof global < "u" ? global : typeof window < "u" ? window : e, "PEGUtil", function() {
			var p = {};
			p.makeAST = function($, F) {
				return function() {
					return F.util.__makeAST.call(null, $().start.line, $().start.column, $().start.offset, arguments);
				};
			}, p.makeUnroll = function(n, $) {
				return function(F, l, u) {
					if (typeof l != "object" || !(l instanceof Array)) throw new $.util.__SyntaxError("unroll: invalid list argument for unrolling", typeof l, "Array", n());
					if (typeof u < "u") {
						typeof u == "number" && (u = [u]);
						var f = [];
						F !== null && f.push(F);
						for (var E = 0; E < l.length; E++) for (var L = 0; L < u.length; L++) f.push(l[E][u[L]]);
						return f;
					} else return F !== null && l.unshift(F), l;
				};
			};
			var i = function(n, $) {
				var F = n.length, l = $ - 20;
				l < 0 && (l = 0);
				var u = $ + 20;
				u > F && (u = F);
				var f = function(L) {
					return L.charCodeAt(0).toString(16).toUpperCase();
				}, E = function(L, h, y) {
					return L.substr(h, y).replace(/\\/g, "\\\\").replace(/\x08/g, "\\b").replace(/\t/g, "\\t").replace(/\n/g, "\\n").replace(/\f/g, "\\f").replace(/\r/g, "\\r").replace(/[\x00-\x07\x0B\x0E\x0F]/g, function(T) {
						return "\\x0" + f(T);
					}).replace(/[\x10-\x1F\x80-\xFF]/g, function(T) {
						return "\\x" + f(T);
					}).replace(/[\u0100-\u0FFF]/g, function(T) {
						return "\\u0" + f(T);
					}).replace(/[\u1000-\uFFFF]/g, function(T) {
						return "\\u" + f(T);
					});
				};
				return {
					prolog: E(n, l, $ - l),
					token: E(n, $, 1),
					epilog: E(n, $ + 1, u - ($ + 1))
				};
			};
			return p.parse = function(n, $, F) {
				if (typeof n != "object") throw new Error("invalid parser object (not an object)");
				if (typeof n.parse != "function") throw new Error("invalid parser object (no \"parse\" function)");
				if (typeof $ != "string") throw new Error("invalid input text (not a string)");
				if (typeof F < "u" && typeof F != "object") throw new Error("invalid options (not an object)");
				typeof F > "u" && (F = {});
				var l = {
					ast: null,
					error: null
				};
				try {
					var u;
					typeof F.makeAST == "function" ? u = F.makeAST : u = function(E, L) {
						return {
							line: E().start.line,
							column: E().start.column,
							offset: E().start.offset,
							args: L
						};
					}, F.util = {
						makeUnroll: p.makeUnroll,
						makeAST: p.makeAST,
						__makeAST: u,
						__SyntaxError: n.SyntaxError
					}, l.ast = n.parse($, F), l.error = null;
				} catch (E) {
					if (l.ast = null, E instanceof n.SyntaxError) {
						var f = function(L, h) {
							return typeof L < "u" ? L : h;
						};
						l.error = {
							line: f(E.location.start.line, 0),
							column: f(E.location.start.column, 0),
							message: E.message,
							found: f(E.found, ""),
							expected: f(E.expected, ""),
							location: i($, f(E.location.start.offset, 0))
						};
					} else l.error = {
						line: 0,
						column: 0,
						message: E.message,
						found: "",
						expected: "",
						location: i("", 0)
					};
				}
				return l;
			}, p.errorMessage = function(n, $) {
				for (var F = n.location, l = "line " + n.line + " (column " + n.column + "): ", u = "", f = 0; f < l.length + F.prolog.length; f++) u += "-";
				return l + F.prolog + F.token + F.epilog + `
` + u + `^
` + n.message + ($ ? "" : `
`);
			}, p;
		});
	})), require_preprocessor = __commonJSMin(((e) => {
		Object.defineProperty(e, "__esModule", { value: !0 }), e.parse = void 0;
		const r = require_prepast(), p = require_PEGUtil(), i = require_interpreter();
		var n = class extends i.BaseInterpreter {
			constructor(F) {
				super(F);
				const l = function(u) {
					this.doinclude.push(this.doinclude[this.doinclude.length - 1] && u);
				};
				this.rt = F, this.ret = "", this.macros = {}, this.macroStack = [], this.doinclude = [!0], this.visitors = {
					TranslationUnit(u, f, E) {
						let L = 0;
						for (; L < f.lines.length;) {
							const h = f.lines[L];
							u.visit(h, E), u.ret += h.space, L++;
						}
						return u.ret;
					},
					Code(u, f, E) {
						if (u.doinclude[u.doinclude.length - 1]) {
							let L = 0;
							for (; L < f.val.length;) {
								const h = u.work(f.val[L]);
								u.ret += h, L++;
							}
						}
					},
					PrepSimpleMacro(u, f, E) {
						u.newMacro(f.Identifier, f.Replacement);
					},
					PrepFunctionMacro(u, f, E) {
						u.newMacroFunction(f.Identifier, f.Args, f.Replacement);
					},
					PrepIncludeLib(u, f, E) {
						u.rt.include(f.name);
					},
					PrepIncludeLocal(u, f, E) {
						const { includes: L } = u.rt.config;
						f.name in L ? L[f.name].load(u.rt) : u.rt.raiseException("cannot find file: " + f.name);
					},
					PrepUndef(u, f, E) {
						u.isMacroDefined(f.Identifier) && delete u.macros[f.Identifier.val];
					},
					PrepIfdef(u, f, E) {
						l(u.isMacroDefined(f.Identifier));
					},
					PrepIfndef(u, f, E) {
						l(!u.isMacroDefined(f.Identifier));
					},
					PrepElse(u, f, E) {
						if (u.doinclude.length > 1) {
							const L = u.doinclude.pop();
							l(!L);
						} else u.rt.raiseException("#else must be used after a #if");
					},
					PrepEndif(u, f, E) {
						u.doinclude.length > 1 ? u.doinclude.pop() : u.rt.raiseException("#endif must be used after a #if");
					},
					unknown(u, f, E) {
						u.rt.raiseException("unhandled syntax " + f.type);
					}
				};
			}
			visit(F, l) {
				if ("type" in F) {
					const u = this.currentNode;
					return this.currentNode = F, F.type in this.visitors ? this.visitors[F.type](this, F, l) : this.visitors.unknown(this, F, l);
				} else this.currentNode = F, this.rt.raiseException("untyped syntax structure: " + JSON.stringify(F));
			}
			isMacroDefined(F) {
				return F.type === "Identifier" ? F.val in this.macros : F.Identifier.val in this.macros;
			}
			isMacro(F) {
				return this.isMacroDefined(F) && "val" in F && this.macros[F.val].type === "simple";
			}
			isMacroFunction(F) {
				return this.isMacroDefined(F) && "Identifier" in F && this.macros[F.Identifier.val].type === "function";
			}
			newMacro(F, l) {
				this.isMacroDefined(F) && this.rt.raiseException("macro " + F.val + " is already defined"), this.macros[F.val] = {
					type: "simple",
					replacement: l
				};
			}
			newMacroFunction(F, l, u) {
				this.isMacroDefined(F) && this.rt.raiseException("macro " + F.val + " is already defined"), this.macros[F.val] = {
					type: "function",
					args: l,
					replacement: u
				};
			}
			work(F) {
				if (F.type === "Seperator") return F.val + F.space;
				if (F in this.macroStack && this.rt.raiseException("recursive macro detected"), this.macroStack.push(F), F.type === "Identifier") return this.replaceMacro(F) + F.space;
				if (F.type === "PrepFunctionMacroCall") return this.replaceMacroFunction(F);
				this.macroStack.pop();
			}
			replaceMacro(F) {
				if (this.isMacro(F)) {
					let l = "";
					const u = this.macros[F.val].replacement;
					let f = 0;
					for (; f < u.length;) {
						const E = this.work(u[f]);
						l += E, f++;
					}
					return l;
				} else return F.val;
			}
			replaceMacroFunction(F) {
				if (this.isMacroFunction(F)) {
					const l = F.Identifier.val, u = F.Args, f = this.macros[l].replacement, { args: E } = this.macros[l];
					if (E.length === u.length) {
						let L = "", h = 0;
						for (; h < f.length;) {
							if (f[h].type === "Seperator") {
								const y = this.work(f[h]);
								L += y;
							} else {
								let y = -1, T = 0;
								for (; T < E.length;) {
									if (f[h].type === "Identifier" && E[T].val === f[h].val) {
										y = T;
										break;
									}
									T++;
								}
								if (y >= 0) {
									let m = "";
									for (T = 0; T < u[y].length;) m += this.work(u[y][T]), T++;
									L += m + f[h].space;
								} else {
									const m = this.work(f[h]);
									L += m;
								}
							}
							h++;
						}
						return L;
					} else this.rt.raiseException("macro " + l + " requires " + E.length + " arguments (" + u.length + " given)");
				} else {
					const l = F.Args, u = [];
					let f = 0;
					for (; f < l.length;) {
						let E = "", L = 0;
						for (; L < l[f].length;) E += this.work(l[f][L]), L++;
						u.push(E), f++;
					}
					return F.Identifier.val + "(" + u.join(",") + ")" + F.space;
				}
			}
			parse(F) {
				const l = p.parse(r, F);
				if (l.error != null) throw new Error(`ERROR: Preprocessing Failure:
` + p.errorMessage(l.error, !0));
				return this.rt.interp = this, this.visit(l.ast, F);
			}
		};
		function $(F, l) {
			return new n(F).parse(l);
		}
		e.parse = $;
	})), require_debugger = __commonJSMin(((e) => {
		Object.defineProperty(e, "__esModule", { value: !0 });
		var r = class {
			constructor(p, i) {
				this.src = p || "", this.srcByLines = (i || p || "").split(`
`), this.prevNode = null, this.done = !1, this.conditions = {
					isStatement(n, $) {
						return $ != null ? $.type.indexOf("Statement") >= 0 : void 0;
					},
					positionChanged(n, $) {
						return n?.eOffset !== $.eOffset || n?.sOffset !== $.sOffset;
					},
					lineChanged(n, $) {
						return n?.sLine !== $.sLine;
					}
				}, this.stopConditions = {
					isStatement: !1,
					positionChanged: !1,
					lineChanged: !0
				};
			}
			setStopConditions(p) {
				this.stopConditions = p;
			}
			setCondition(p, i) {
				this.conditions[p] = i;
			}
			disableCondition(p) {
				this.stopConditions[p] = !1;
			}
			enableCondition(p) {
				this.stopConditions[p] = !0;
			}
			getSource() {
				return this.src;
			}
			start(p, i) {
				return this.rt = p, this.gen = i;
			}
			continue() {
				for (;;) {
					const p = this.next();
					if (p !== !1) return p;
					const i = this.nextNode();
					for (const n of Object.keys(this.stopConditions)) if (this.stopConditions[n] && this.conditions[n](this.prevNode, i)) return !1;
				}
			}
			next() {
				this.prevNode = this.nextNode();
				const p = this.gen.next();
				return p.done ? (this.done = !0, p.value) : !1;
			}
			nextLine() {
				const p = this.nextNode();
				return p ? this.srcByLines[p.sLine - 1] : this.srcByLines[0];
			}
			nextNodeText() {
				const p = this.nextNode();
				return p ? this.src.slice(p.sOffset, p.eOffset).trim() : "";
			}
			nextNode() {
				return this.done ? {
					type: null,
					sOffset: -1,
					sLine: -1,
					sColumn: -1,
					eOffset: -1,
					eLine: -1,
					eColumn: -1
				} : this.rt.interp.currentNode;
			}
			variable(p) {
				if (p) {
					const i = this.rt.readVar(p);
					return {
						type: this.rt.makeTypeString(i.t),
						value: i.v
					};
				} else {
					const i = /* @__PURE__ */ new Set(), n = [];
					for (let $ = this.rt.scope.length - 1; $ >= 0; $--) for (p of Object.keys(this.rt.scope[$].variables)) {
						const F = this.rt.scope[$].variables[p];
						typeof F == "object" && "t" in F && "v" in F && (i.has(p) || (i.add(p), n.push({
							name: p,
							type: this.rt.makeTypeString(F.t),
							value: this.rt.makeValueString(F)
						})));
					}
					return n;
				}
			}
		};
		e.default = r;
	})), require_iostream = __commonJSMin(((e, r) => {
		const p = function(n) {
			const $ = /^\s*/.exec(n);
			return $ && $.length > 0 ? n.substring($[0].length) : n;
		}, i = function(n, $, F, l) {
			const u = $.exec(F);
			if (u == null || u.length === 0) n.raiseException("input format mismatch " + n.makeTypeString(l) + " with buffer=" + F);
			else return u;
		};
		r.exports = { load(n) {
			const { stdio: $ } = n.config, F = n.newClass("istream", []), l = {
				t: F,
				v: {
					buf: $.drain(),
					istream: $,
					members: {}
				},
				left: !1
			};
			n.scope[0].variables.cin = l;
			const u = n.normalPointerType(n.charTypeLiteral);
			n.types[n.getTypeSignature(F)] = {
				father: "object",
				handlers: { "o(>>)": { default(m, O, M) {
					M.left || m.raiseException("only left value can be used as storage"), m.isPrimitiveType(M.t) || m.raiseException(">> operator in istream cannot accept " + m.makeTypeString(M.t));
					let W = O.v.buf;
					O.v.eofbit = W.length === 0;
					let Q, Z;
					switch (M.t.name) {
						case "char":
						case "signed char":
						case "unsigned char":
							W = p(W), Q = i(m, /^./, W, M.t), Z = Q[0].charCodeAt(0);
							break;
						case "short":
						case "short int":
						case "signed short":
						case "signed short int":
						case "unsigned short":
						case "unsigned short int":
						case "int":
						case "signed int":
						case "unsigned":
						case "unsigned int":
						case "long":
						case "long int":
						case "signed long":
						case "signed long int":
						case "unsigned long":
						case "unsigned long int":
						case "long long":
						case "long long int":
						case "signed long long":
						case "signed long long int":
						case "unsigned long long":
						case "unsigned long long int":
							W = p(W), Q = i(m, /^[-+]?(?:([0-9]*)([eE]\+?[0-9]+)?)|0/, W, M.t), Z = parseInt(Q[0], 10);
							break;
						case "float":
						case "double":
							W = p(W), Q = i(m, /^[-+]?(?:[0-9]*\.[0-9]+([eE][-+]?[0-9]+)?)|(?:([1-9][0-9]*)([eE]\+?[0-9]+)?)/, W, M.t), Z = parseFloat(Q[0]);
							break;
						case "bool":
							W = p(W), Q = i(m, /^(true|false)/, W, M.t), Z = Q[0] === "true";
							break;
						default: m.raiseException(">> operator in istream cannot accept " + m.makeTypeString(M.t));
					}
					const k = Q[0].length;
					return O.v.failbit = k === 0, O.v.failbit || (M.v = m.val(M.t, Z).v, O.v.buf = W.substring(k)), O;
				} } }
			};
			const f = function(m, O, M) {
				m.isStringType(M.t) || m.raiseException("only a pointer to string can be used as storage");
				let W = O.v.buf;
				O.v.eofbit = W.length === 0, W = p(W);
				const Q = i(m, /^\S*/, W, M.t)[0];
				O.v.failbit = Q.length === 0, O.v.buf = W.substring(Q.length);
				const Z = M.v.position, k = M.v.target;
				k.length - Z <= Q.length && m.raiseException(`target string buffer is ${Q.length - (k.length - Z)} too short`);
				for (let te = 0, ie = Q.length, ue = 0 <= ie; ue ? te < ie : te > ie; ue ? te++ : te--) k[te + Z] = m.val(m.charTypeLiteral, Q.charCodeAt(te));
				return k[Q.length + Z] = m.val(m.charTypeLiteral, 0), O;
			};
			n.regOperator(f, l.t, ">>", [u], l.t);
			const E = function(m, O, M, W, Q) {
				let Z;
				m.isStringType(M.t) || m.raiseException("only a pointer to string can be used as storage");
				const k = W.v, te = Q != null ? String.fromCharCode(Q.v) : `
`, ie = O.v.buf;
				O.v.eofbit = ie.length === 0;
				let ue = i(m, new RegExp(`^[^${te}]*`), ie, M.t)[0];
				ue.length + 1 > k && (ue = ue.substring(0, k - 1)), ie.charAt(ue.length) === te.charAt(0) ? (Z = !0, O.v.failbit = !1) : O.v.failbit = ue.length === 0, O.v.buf = ie.substring(ue.length + (Z ? 1 : 0));
				const Se = M.v.position, Xe = M.v.target;
				Xe.length - Se <= ue.length && m.raiseException(`target string buffer is ${ue.length - (Xe.length - Se)} too short`);
				for (let Oe = 0, be = ue.length, Fr = 0 <= be; Fr ? Oe < be : Oe > be; Fr ? Oe++ : Oe--) Xe[Oe + Se] = m.val(m.charTypeLiteral, ue.charCodeAt(Oe));
				return Xe[ue.length + Se] = m.val(m.charTypeLiteral, 0), O;
			};
			n.regFunc(E, l.t, "getline", [
				u,
				n.intTypeLiteral,
				n.charTypeLiteral
			], l.t), n.regFunc(E, l.t, "getline", [u, n.intTypeLiteral], l.t);
			const L = function(m, O) {
				const M = O.v.buf;
				if (O.v.eofbit = M.length === 0, O.v.eofbit) return m.val(m.intTypeLiteral, -1);
				{
					const W = i(m, /^.|[\r\n]/, M, m.charTypeLiteral);
					O.v.buf = M.substring(W.length);
					const Q = W[0].charCodeAt(0);
					return m.val(m.intTypeLiteral, Q);
				}
			};
			n.regFunc(L, l.t, "get", [], n.intTypeLiteral);
			const h = (m, O) => m.val(m.boolTypeLiteral, !O.v.failbit);
			n.regOperator(h, l.t, "bool", [], n.boolTypeLiteral);
			const y = {
				t: n.newClass("ostream", []),
				v: {
					ostream: $,
					members: {}
				},
				left: !1
			};
			n.scope[0].variables.cout = y, n.types[n.getTypeSignature(y.t)] = {
				father: "object",
				handlers: { "o(<<)": { default(m, O, M) {
					let W;
					return O.manipulators != null && (M = O.manipulators.use(M)), m.isPrimitiveType(M.t) ? M.t.name.indexOf("char") >= 0 ? W = String.fromCharCode(M.v) : M.t.name === "bool" ? W = M.v ? "1" : "0" : W = M.v.toString() : m.isStringType(M) ? W = m.getStringFromCharArray(M) : m.raiseException("<< operator in ostream cannot accept " + m.makeTypeString(M.t)), O.v.ostream.write(W), O;
				} } }
			};
			const T = n.val(n.charTypeLiteral, 10);
			n.scope[0].variables.endl = T;
		} };
	})), require_cctype = __commonJSMin(((e, r) => {
		r.exports = { load(p) {
			p.regFunc((function(i, n, $) {
				const F = i.getFunc("global", "isdigit", [i.intTypeLiteral])(i, n, $);
				return F.v ? F : i.getFunc("global", "isalpha", [i.intTypeLiteral])(i, n, $);
			}), "global", "isalnum", [p.intTypeLiteral], p.intTypeLiteral), p.regFunc((function(i, n, $) {
				const F = $.v >= 48 && $.v <= 57 ? 1 : 0;
				return i.val(i.intTypeLiteral, F);
			}), "global", "isdigit", [p.intTypeLiteral], p.intTypeLiteral), p.regFunc((function(i, n, $) {
				const F = i.getFunc("global", "isupper", [i.intTypeLiteral])(i, n, $);
				return F.v ? F : i.getFunc("global", "islower", [i.intTypeLiteral])(i, n, $);
			}), "global", "isalpha", [p.intTypeLiteral], p.intTypeLiteral), p.regFunc((function(i, n, $) {
				const F = [
					32,
					9,
					10,
					11,
					12,
					13
				].includes($.v) ? 1 : 0;
				return i.val(i.intTypeLiteral, F);
			}), "global", "isspace", [p.intTypeLiteral], p.intTypeLiteral), p.regFunc((function(i, n, $) {
				const F = $.v >= 0 && $.v <= 31 || $.v === 127 ? 1 : 0;
				return i.val(i.intTypeLiteral, F);
			}), "global", "iscntrl", [p.intTypeLiteral], p.intTypeLiteral), p.regFunc((function(i, n, $) {
				const F = $.v > 31 && $.v !== 127 ? 1 : 0;
				return i.val(i.intTypeLiteral, F);
			}), "global", "isprint", [p.intTypeLiteral], p.intTypeLiteral), p.regFunc((function(i, n, $) {
				let F = i.getFunc("global", "isspace", [i.intTypeLiteral])(i, n, $);
				return !F.v && (F = i.getFunc("global", "isgraph", [i.intTypeLiteral])(i, n, $), !F.v) ? i.val(i.intTypeLiteral, 1) : i.val(i.intTypeLiteral, 0);
			}), "global", "isgraph", [p.intTypeLiteral], p.intTypeLiteral), p.regFunc((function(i, n, $) {
				const F = $.v >= 97 && $.v <= 122 ? 1 : 0;
				return i.val(i.intTypeLiteral, F);
			}), "global", "islower", [p.intTypeLiteral], p.intTypeLiteral), p.regFunc((function(i, n, $) {
				const F = $.v >= 65 && $.v <= 90 ? 1 : 0;
				return i.val(i.intTypeLiteral, F);
			}), "global", "isupper", [p.intTypeLiteral], p.intTypeLiteral), p.regFunc((function(i, n, $) {
				let F = i.getFunc("global", "isgraph", [i.intTypeLiteral])(i, n, $);
				return F.v && (F = i.getFunc("global", "isalnum", [i.intTypeLiteral])(i, n, $), !F.v) ? i.val(i.intTypeLiteral, 1) : i.val(i.intTypeLiteral, 0);
			}), "global", "ispunct", [p.intTypeLiteral], p.intTypeLiteral), p.regFunc((function(i, n, $) {
				const F = $.v >= 65 && $.v <= 70 || $.v >= 97 && $.v <= 102 || $.v >= 48 && $.v <= 57 ? 1 : 0;
				return i.val(i.intTypeLiteral, F);
			}), "global", "isxdigit", [p.intTypeLiteral], p.intTypeLiteral), p.regFunc((function(i, n, $) {
				return i.getFunc("global", "isupper", [i.intTypeLiteral])(i, n, $).v ? i.val(i.intTypeLiteral, $.v + 32) : $;
			}), "global", "tolower", [p.intTypeLiteral], p.intTypeLiteral), p.regFunc((function(i, n, $) {
				return i.getFunc("global", "islower", [i.intTypeLiteral])(i, n, $).v ? i.val(i.intTypeLiteral, $.v - 32) : $;
			}), "global", "toupper", [p.intTypeLiteral], p.intTypeLiteral);
		} };
	})), require_cstring_strcpy = __commonJSMin(((e, r) => {
		r.exports = function(p, i, n, $) {
			if (p.isArrayType(n) && p.isArrayType($)) {
				const F = $.v.target;
				let l = $.v.position;
				const u = n.v.target;
				let f = n.v.position;
				for (; l < F.length && f < u.length && F[l].v !== 0;) u[f] = p.clone(F[l]), l++, f++;
				l === F.length ? p.raiseException("source string does not have a pending \"\\0\"") : f === u.length - 1 ? p.raiseException("destination array is not big enough") : u[f] = p.val(p.charTypeLiteral, 0);
			} else p.raiseException("destination or source is not an array");
			return n;
		};
	})), require_cstring = __commonJSMin(((e, r) => {
		r.exports = { load(p) {
			const i = p.normalPointerType(p.charTypeLiteral), n = p.primitiveType("unsigned int"), $ = require_cstring_strcpy();
			return p.regFunc($, "global", "strcpy", [i, i], i), p.regFunc((function(F, l, u, f, E) {
				if (F.isArrayType(u.t) && F.isArrayType(f.t)) {
					const L = f.v.target;
					let h = f.v.position;
					const y = u.v.target;
					let T = u.v.position, m = E.v;
					for (; m > 0 && h < L.length && T < y.length - 1 && L[h].v !== 0;) y[T] = F.clone(L[h]), m--, h++, T++;
					if (L[h].v === 0) for (; m > 0 && T < y.length;) y[T++] = F.val(F.charTypeLiteral, 0);
					h === L.length ? F.raiseException("source string does not have a pending \"\\0\"") : T === y.length - 1 && F.raiseException("destination array is not big enough");
				} else F.raiseException("destination or source is not an array");
				return u;
			}), "global", "strncpy", [
				i,
				i,
				n
			], i), p.regFunc((function(F, l, u, f) {
				if (F.isArrayType(u.t) && F.isArrayType(f.t)) {
					let E;
					if (f.v.target === u.v.target) {
						let y;
						const T = f.v.position, m = u.v.position;
						T < m ? (y = F.getFunc("global", "strlen", [i])(F, null, f).v, T + y + 1 >= m && F.raiseException("overlap is not allowed")) : (y = F.getFunc("global", "strlen", [i])(F, null, f).v, E = F.getFunc("global", "strlen", [i])(F, null, u).v, m + y + E + 1 >= T && F.raiseException("overlap is not allowed"));
					}
					E = F.getFunc("global", "strlen", [i])(F, null, u).v;
					const L = F.arrayPointerType(F.charTypeLiteral, u.t.size), h = F.val(L, F.makeArrayPointerValue(u.v.target, u.v.position + E));
					return F.getFunc("global", "strcpy", [i, i])(F, null, h, f);
				} else F.raiseException("destination or source is not an array");
				return u;
			}), "global", "strcat", [i, i], i), p.regFunc((function(F, l, u, f, E) {
				if (F.isArrayType(u.t) && F.isArrayType(f.t)) {
					let L;
					if (f.v.target === u.v.target) {
						let y;
						const T = f.v.position, m = u.v.position, O = E.v;
						T < m ? (y = F.getFunc("global", "strlen", [i])(F, null, f).v, y > O && (y = O), T + y + 1 >= m && F.raiseException("overlap is not allowed")) : (y = F.getFunc("global", "strlen", [i])(F, null, f).v, y > O && (y = O), L = F.getFunc("global", "strlen", [i])(F, null, u).v, m + y + L + 1 >= T && F.raiseException("overlap is not allowed"));
					}
					L = F.getFunc("global", "strlen", [i])(F, null, u).v;
					const h = F.val(i, F.makeArrayPointerValue(u.v.target, u.v.position + L));
					return F.getFunc("global", "strncpy", [
						i,
						i,
						n
					])(F, null, h, f, E);
				} else F.raiseException("destination or source is not an array");
				return u;
			}), "global", "strncat", [
				i,
				i,
				n
			], i), p.regFunc((function(F, l, u) {
				if (F.isArrayType(u)) {
					const f = u.v.target;
					let E = u.v.position;
					for (; E < f.length && f[E].v !== 0;) E++;
					return E === f.length ? F.raiseException("target string does not have a pending \"\\0\"") : F.val(F.intTypeLiteral, E - u.v.position);
				} else return F.raiseException("target is not an array");
			}), "global", "strlen", [i], n), p.regFunc((function(F, l, u, f) {
				if (F.isArrayType(u) && F.isArrayType(f)) {
					const E = f.v.target;
					let L = f.v.position;
					const h = u.v.target;
					let y = u.v.position;
					for (; L < E.length && y < h.length && E[L].v === h[L].v;) L++, y++;
					return F.val(F.intTypeLiteral, h[L].v - E[L].v);
				} else return F.raiseException("str1 or str2 is not an array");
			}), "global", "strcmp", [i, i], p.intTypeLiteral), p.regFunc((function(F, l, u, f, E) {
				if (F.isArrayType(u) && F.isArrayType(f)) {
					const L = f.v.target;
					let h = f.v.position;
					const y = u.v.target;
					let T = u.v.position, m = E.v;
					for (; m > 0 && h < L.length && T < y.length && L[h].v === y[h].v;) h++, T++, m--;
					return F.val(F.intTypeLiteral, y[h].v - L[h].v);
				} else return F.raiseException("str1 or str2 is not an array");
			}), "global", "strncmp", [
				i,
				i,
				n
			], p.intTypeLiteral), p.regFunc((function(F, l, u, f) {
				if (F.isArrayType(u)) {
					const E = u.v.target;
					let L = u.v.position;
					for (; L < E.length && E[L].v !== 0 && E[L].v !== f.v;) L++;
					return E[L].v === 0 ? F.val(i, F.nullPointerValue) : E[L].v === f.v ? F.val(i, F.makeArrayPointerValue(E, L)) : F.raiseException("target string does not have a pending \"\\0\"");
				} else return F.raiseException("str1 or str2 is not an array");
			}), "global", "strchr", [i, p.charTypeLiteral], i), p.regFunc((function(F, l, u, f) {
				if (F.isArrayType(u)) {
					const E = u.v.target;
					let L = u.v.position, h = -1;
					for (; L < E.length && E[L].v !== 0;) E[L].v === f.v && (h = L), L++;
					return E[L].v === 0 ? h >= 0 ? F.val(i, F.makeArrayPointerValue(E, h)) : F.val(i, F.nullPointerValue) : F.raiseException("target string does not have a pending \"\\0\"");
				} else return F.raiseException("str1 or str2 is not an array");
			}), "global", "strrchr", [i, p.charTypeLiteral], i), p.regFunc((function(F, l, u, f) {
				if (F.isArrayType(u) && F.isArrayType(f)) {
					const E = u.v.target;
					let L = u.v.position;
					const h = f.v.target;
					for (; L < E.length && E[L].v !== 0;) {
						let y = f.v.position, T = L;
						for (; y < h.length && u.v.target[T].v === f.v.target[y].v;) T++, y++;
						if (y === h.length) break;
						L++;
					}
					return E[L].v === 0 ? F.val(i, F.nullPointerValue) : L === E.length ? F.raiseException("target string does not have a pending \"\\0\"") : F.val(i, F.makeArrayPointerValue(E, L));
				} else return F.raiseException("str1 or str2 is not an array");
			}), "global", "strstr", [i, p.charTypeLiteral], i);
		} };
	})), require_cmath = __commonJSMin(((e, r) => {
		r.exports = { load(p) {
			const i = p.doubleTypeLiteral, n = "global";
			p.regFunc((($, F, l) => $.val(i, Math.cos(l.v))), n, "cos", [i], i), p.regFunc((($, F, l) => $.val(i, Math.sin(l.v))), n, "sin", [i], i), p.regFunc((($, F, l) => $.val(i, Math.tan(l.v))), n, "tan", [i], i), p.regFunc((($, F, l) => $.val(i, Math.acos(l.v))), n, "acos", [i], i), p.regFunc((($, F, l) => $.val(i, Math.asin(l.v))), n, "asin", [i], i), p.regFunc((($, F, l) => $.val(i, Math.atan(l.v))), n, "atan", [i], i), p.regFunc((($, F, l, u) => $.val(i, Math.atan(l.v / u.v))), n, "atan2", [i, i], i), p.regFunc((($, F, l) => $.val(i, Math.cosh(l.v))), n, "cosh", [i], i), p.regFunc((($, F, l) => $.val(i, Math.sinh(l.v))), n, "sinh", [i], i), p.regFunc((($, F, l) => $.val(i, Math.tanh(l.v))), n, "tanh", [i], i), p.regFunc((($, F, l) => $.val(i, Math.acosh(l.v))), n, "acosh", [i], i), p.regFunc((($, F, l) => $.val(i, Math.asinh(l.v))), n, "asinh", [i], i), p.regFunc((($, F, l) => $.val(i, Math.atanh(l.v))), n, "atanh", [i], i), p.regFunc((($, F, l) => $.val(i, Math.exp(l.v))), n, "exp", [i], i), p.regFunc((($, F, l) => $.val(i, Math.log(l.v))), n, "log", [i], i), p.regFunc((($, F, l) => $.val(i, Math.log10(l.v))), n, "log10", [i], i), p.regFunc((($, F, l, u) => $.val(i, Math.pow(l.v, u.v))), n, "pow", [i, i], i), p.regFunc((($, F, l) => $.val(i, Math.sqrt(l.v))), n, "sqrt", [i], i), p.regFunc((($, F, l) => $.val(i, Math.ceil(l.v))), n, "ceil", [i], i), p.regFunc((($, F, l) => $.val(i, Math.floor(l.v))), n, "floor", [i], i), p.regFunc((($, F, l) => $.val(i, Math.abs(l.v))), n, "fabs", [i], i), p.regFunc((($, F, l) => $.val(i, Math.abs(l.v))), n, "abs", [i], i);
		} };
	})), require___vite_browser_external = __commonJSMin(((e, r) => {
		r.exports = {};
	})), node_stream_exports = __exportAll({ Stream: () => Stream }), Stream, init_node_stream = __esmMin((() => {
		Stream = class {};
	})), require_printf = __commonJSMin(((e, r) => {
		var p = require___vite_browser_external(), i = function($, F, l, u) {
			for (var f = [], E, L, h = 0; E = F.exec($);) {
				if (L = $.slice(h, F.lastIndex - E[0].length), L.length && f.push(L), l) {
					var y = l.apply(u, E.slice(1).concat(f.length));
					typeof y < "u" && (y.specifier === "%" ? f.push("%") : f.push(y));
				}
				h = F.lastIndex;
			}
			return L = $.slice(h), L.length && f.push(L), f;
		}, n = function($) {
			this._mapped = !1, this._format = $, this._tokens = i($, this._re, this._parseDelim, this);
		};
		n.prototype._re = /\%(?:\(([\w_.]+)\)|([1-9]\d*)\$)?([0 +\-\#]*)(\*|\d+)?(?:(\.)(\*|\d+)?)?[hlL]?([\%bscdeEfFgGioOuxX])/g, n.prototype._parseDelim = function($, F, l, u, f, E, L) {
			return $ && (this._mapped = !0), {
				mapping: $,
				intmapping: F,
				flags: l,
				_minWidth: u,
				period: f,
				_precision: E,
				specifier: L
			};
		}, n.prototype._specifiers = {
			b: {
				base: 2,
				isInt: !0
			},
			o: {
				base: 8,
				isInt: !0
			},
			x: {
				base: 16,
				isInt: !0
			},
			X: {
				extend: ["x"],
				toUpper: !0
			},
			d: {
				base: 10,
				isInt: !0
			},
			i: { extend: ["d"] },
			u: {
				extend: ["d"],
				isUnsigned: !0
			},
			c: { setArg: function($) {
				if (!isNaN($.arg)) {
					var F = parseInt($.arg);
					if (F < 0 || F > 127) throw new Error("invalid character code passed to %c in printf");
					$.arg = isNaN(F) ? "" + F : String.fromCharCode(F);
				}
			} },
			s: { setMaxWidth: function($) {
				$.maxWidth = $.period == "." ? $.precision : -1;
			} },
			e: {
				isDouble: !0,
				doubleNotation: "e"
			},
			E: {
				extend: ["e"],
				toUpper: !0
			},
			f: {
				isDouble: !0,
				doubleNotation: "f"
			},
			F: { extend: ["f"] },
			g: {
				isDouble: !0,
				doubleNotation: "g"
			},
			G: {
				extend: ["g"],
				toUpper: !0
			},
			O: { isObject: !0 }
		}, n.prototype.format = function($) {
			if (this._mapped && typeof $ != "object") throw new Error("format requires a mapping");
			for (var F = "", l = 0, u = 0, f; u < this._tokens.length; u++) if (f = this._tokens[u], typeof f == "string") F += f;
			else {
				if (this._mapped) {
					for (var E = f.mapping.split("."), L = $, h = 0, y = E.length; h < y && (L = L[E[h]], !(typeof L > "u")); h++);
					if (typeof L > "u") throw new Error("missing key '" + f.mapping + "'");
					f.arg = L;
				} else {
					if (f.intmapping && (l = parseInt(f.intmapping) - 1), l >= arguments.length) throw new Error("got " + arguments.length + " printf arguments, insufficient for '" + this._format + "'");
					f.arg = arguments[l++];
				}
				if (!f.compiled) {
					f.compiled = !0, f.sign = "", f.zeroPad = !1, f.rightJustify = !1, f.alternative = !1;
					for (var T = {}, m = f.flags.length; m--;) {
						var O = f.flags.charAt(m);
						switch (T[O] = !0, O) {
							case " ":
								f.sign = " ";
								break;
							case "+":
								f.sign = "+";
								break;
							case "0":
								f.zeroPad = !T["-"];
								break;
							case "-":
								f.rightJustify = !0, f.zeroPad = !1;
								break;
							case "#":
								f.alternative = !0;
								break;
							default: throw Error("bad formatting flag '" + f.flags.charAt(m) + "'");
						}
					}
					f.minWidth = f._minWidth ? parseInt(f._minWidth) : 0, f.maxWidth = -1, f.toUpper = !1, f.isUnsigned = !1, f.isInt = !1, f.isDouble = !1, f.isObject = !1, f.precision = 1, f.period == "." && (f._precision ? f.precision = parseInt(f._precision) : f.precision = 0);
					var M = this._specifiers[f.specifier];
					if (typeof M > "u") throw new Error("unexpected specifier '" + f.specifier + "'");
					if (M.extend) {
						var W = this._specifiers[M.extend];
						for (var Q in W) M[Q] = W[Q];
						delete M.extend;
					}
					for (var Z in M) f[Z] = M[Z];
				}
				if (typeof f.setArg == "function" && f.setArg(f), typeof f.setMaxWidth == "function" && f.setMaxWidth(f), f._minWidth == "*") {
					if (this._mapped) throw new Error("* width not supported in mapped formats");
					if (f.minWidth = parseInt(arguments[l++]), isNaN(f.minWidth)) throw new Error("the argument for * width at position " + l + " is not a number in " + this._format);
					f.minWidth < 0 && (f.rightJustify = !0, f.minWidth = -f.minWidth);
				}
				if (f._precision == "*" && f.period == ".") {
					if (this._mapped) throw new Error("* precision not supported in mapped formats");
					if (f.precision = parseInt(arguments[l++]), isNaN(f.precision)) throw Error("the argument for * precision at position " + l + " is not a number in " + this._format);
					f.precision < 0 && (f.precision = 1, f.period = "");
				}
				f.isInt ? (f.period == "." && (f.zeroPad = !1), this.formatInt(f)) : f.isDouble ? (f.period != "." && (f.precision = 6), this.formatDouble(f)) : f.isObject && this.formatObject(f), this.fitField(f), F += "" + f.arg;
			}
			return F;
		}, n.prototype._zeros10 = "0000000000", n.prototype._spaces10 = "          ", n.prototype.formatInt = function($) {
			var F = parseInt($.arg);
			if (!isFinite(F)) {
				if (typeof $.arg != "number") throw new Error("format argument '" + $.arg + "' not an integer; parseInt returned " + F);
				F = 0;
			}
			F < 0 && ($.isUnsigned || $.base != 10) && (F = 4294967295 + F + 1), F < 0 ? ($.arg = (-F).toString($.base), this.zeroPad($), $.arg = "-" + $.arg) : ($.arg = F.toString($.base), !F && !$.precision ? $.arg = "" : this.zeroPad($), $.sign && ($.arg = $.sign + $.arg)), $.base == 16 && ($.alternative && ($.arg = "0x" + $.arg), $.arg = $.toUpper ? $.arg.toUpperCase() : $.arg.toLowerCase()), $.base == 8 && $.alternative && $.arg.charAt(0) != "0" && ($.arg = "0" + $.arg);
		}, n.prototype.formatDouble = function($) {
			var F = parseFloat($.arg);
			if (!isFinite(F)) {
				if (typeof $.arg != "number") throw new Error("format argument '" + $.arg + "' not a float; parseFloat returned " + F);
				F = 0;
			}
			switch ($.doubleNotation) {
				case "e":
					$.arg = F.toExponential($.precision);
					break;
				case "f":
					$.arg = F.toFixed($.precision);
					break;
				case "g":
					Math.abs(F) < 1e-4 ? $.arg = F.toExponential($.precision > 0 ? $.precision - 1 : $.precision) : $.arg = F.toPrecision($.precision), $.alternative || ($.arg = $.arg.replace(/(\..*[^0])0*e/, "$1e"), $.arg = $.arg.replace(/\.0*e/, "e").replace(/\.0$/, ""));
					break;
				default: throw new Error("unexpected double notation '" + $.doubleNotation + "'");
			}
			$.arg = $.arg.replace(/e\+(\d)$/, "e+0$1").replace(/e\-(\d)$/, "e-0$1"), $.alternative && ($.arg = $.arg.replace(/^(\d+)$/, "$1."), $.arg = $.arg.replace(/^(\d+)e/, "$1.e")), F >= 0 && $.sign && ($.arg = $.sign + $.arg), $.arg = $.toUpper ? $.arg.toUpperCase() : $.arg.toLowerCase();
		}, n.prototype.formatObject = function($) {
			var F = $.period === "." ? $.precision : null;
			$.arg = p.inspect($.arg, {
				showHidden: !$.alternative,
				depth: F,
				colors: $.sign,
				compact: !0
			});
		}, n.prototype.zeroPad = function($, F) {
			F = arguments.length == 2 ? F : $.precision;
			var l = !1;
			typeof $.arg != "string" && ($.arg = "" + $.arg), $.arg.substr(0, 1) === "-" && (l = !0, $.arg = $.arg.substr(1));
			for (var u = F - 10; $.arg.length < u;) $.arg = $.rightJustify ? $.arg + this._zeros10 : this._zeros10 + $.arg;
			var f = F - $.arg.length;
			$.arg = $.rightJustify ? $.arg + this._zeros10.substring(0, f) : this._zeros10.substring(0, f) + $.arg, l && ($.arg = "-" + $.arg);
		}, n.prototype.fitField = function($) {
			if ($.maxWidth >= 0 && $.arg.length > $.maxWidth && ($.arg = $.arg.substring(0, $.maxWidth)), $.zeroPad) {
				this.zeroPad($, $.minWidth);
				return;
			}
			this.spacePad($);
		}, n.prototype.spacePad = function($, F) {
			F = arguments.length == 2 ? F : $.minWidth, typeof $.arg != "string" && ($.arg = "" + $.arg);
			for (var l = F - 10; $.arg.length < l;) $.arg = $.rightJustify ? $.arg + this._spaces10 : this._spaces10 + $.arg;
			var u = F - $.arg.length;
			$.arg = $.rightJustify ? $.arg + this._spaces10.substring(0, u) : this._spaces10.substring(0, u) + $.arg;
		}, r.exports = function() {
			var $ = Array.prototype.slice.call(arguments), F, l;
			$[0] instanceof (init_node_stream(), __toCommonJS(node_stream_exports)).Stream && (F = $.shift()), l = $.shift();
			var u = new n(l), f = u.format.apply(u, $);
			if (F) F.write(f);
			else return f;
		}, r.exports.Formatter = n;
	})), require_cstdio = __commonJSMin(((e, r) => {
		const p = require_printf(), i = 0, n = function(l, u) {
			switch (u) {
				case "d":
				case "i": return l.intTypeLiteral;
				case "u":
				case "o":
				case "x":
				case "X": return l.unsignedintTypeLiteral;
				case "f":
				case "F": return l.floatTypeLiteral;
				case "e":
				case "E":
				case "g":
				case "G":
				case "a":
				case "A": return l.doubleTypeLiteral;
				case "c": return l.charTypeLiteral;
				case "s": return l.normalPointerType(l.charTypeLiteral);
				case "p": return l.normalPointerType(l.voidTypeLiteral);
				case "n": l.raiseException("%n is not supported");
			}
		}, $ = function(l, u, ...f) {
			let E = 0;
			const L = /%(?:[-+ #0])?(?:[0-9]+|\*)?(?:\.(?:[0-9]+|\*))?([diuoxXfFeEgGaAcspn])/g;
			return (() => {
				let h;
				const y = [];
				for (; (h = L.exec(u)) != null;) {
					const T = n(l, h[1]);
					f.length <= E && l.raiseException(`insufficient arguments (at least ${E + 1} is required)`);
					const m = f[E++], O = l.cast(T, m);
					l.isStringType(O) ? y.push(l.getStringFromCharArray(O)) : ((O.v == null || typeof O.v == "number" && isNaN(O.v)) && l.raiseException("uninitialized value when using printf"), y.push(O.v));
				}
				return y;
			})();
		};
		function F(l, u, f) {
			const E = [], L = l < u, h = f ? L ? u + 1 : u - 1 : u;
			for (let y = l; L ? y < h : y > h; L ? y++ : y--) E.push(y);
			return E;
		}
		r.exports = { load(l) {
			const u = l.normalPointerType(l.charTypeLiteral), { stdio: f } = l.config;
			let E = f.drain();
			const L = function() {
				let U = "";
				if (E.length > 0) return U = E[0], E = E.substr(1), U;
				throw new Error("EOF");
			}, h = function() {
				let U;
				const V = E.indexOf(`
`);
				return V > -1 ? (U = E.substr(0, V), E = E.replace(`${U}
`, "")) : (U = E, E = ""), U;
			}, y = require_cstring_strcpy(), T = function(U, ...V) {
				if (l.isStringType(U.t)) {
					const H = l.getStringFromCharArray(U), ne = $(l, H, ...V), K = p(H, ...ne);
					return l.makeCharArrayFromString(K);
				} else l.raiseException("format must be a string");
			}, m = function(U, V, H, ne, ...K) {
				const j = T(ne, ...K);
				return y(U, null, [H, j]), U.val(U.intTypeLiteral, j.v.target.length);
			};
			l.regFunc(m, "global", "sprintf", [
				u,
				u,
				"?"
			], l.intTypeLiteral);
			const O = function(U, V, H, ...ne) {
				const K = T(H, ...ne), j = U.getStringFromCharArray(K);
				return f.write(j), U.val(U.intTypeLiteral, K.v.target.length);
			};
			l.regFunc(O, "global", "printf", [u, "?"], l.intTypeLiteral);
			const M = function(U, V) {
				try {
					const H = L();
					return U.val(U.intTypeLiteral, H.charCodeAt(0));
				} catch {
					return U.val(U.intTypeLiteral, i);
				}
			};
			l.regFunc(M, "global", "getchar", [], l.intTypeLiteral);
			const W = function(U, V, H) {
				const ne = h(), K = H.v.target;
				for (let j = 0, ce = ne.length, oe = 0 <= ce; oe ? j <= ce : j >= ce; oe ? j++ : j--) try {
					K[j] = U.val(U.charTypeLiteral, ne.charCodeAt(j));
				} catch {
					K[j] = U.val(U.charTypeLiteral, 0);
				}
				return K[ne.length] = U.val(U.charTypeLiteral, 0), U.val(u, H.v);
			};
			l.regFunc(W, "global", "gets", [u], u);
			const Q = function(U, V, H) {
				const ne = U.makeCharArrayFromString("%c");
				return O(U, null, ne, H), H;
			};
			l.regFunc(Q, "global", "putchar", [l.charTypeLiteral], l.intTypeLiteral);
			const Z = function(U, V, H) {
				const ne = U.makeCharArrayFromString("%s");
				return O(U, null, ne, H), U.val(U.intTypeLiteral, 1);
			};
			l.regFunc(Z, "global", "puts", [u], l.intTypeLiteral);
			const k = {
				a: 97,
				f: 102,
				A: 65,
				F: 70,
				0: 48,
				8: 56,
				9: 57
			}, te = function(U) {
				let V = 0, H = 0;
				U = U.replace(/^[0O][Xx]/, "");
				for (let K = U.length - 1; K >= 0; K--) {
					const j = ne(U[K], H++);
					if (j !== null) V += j;
					else throw new Error("invalid hex " + U);
				}
				function ne(K, j) {
					let ce;
					const oe = K.charCodeAt(0);
					if (k.a <= oe && oe <= k.f) ce = oe - k.a + 10;
					else if (k.A <= oe && oe <= k.F) ce = oe - k.a + 10;
					else if (k[0] < oe && oe <= k[9]) ce = oe - k[0];
					else throw new Error(`Invalid ascii [${K}]`);
					return ce *= Math.pow(16, j), ce;
				}
				return V;
			}, ie = function(U) {
				U = U.replace(/^0/, "");
				let V = 0, H = 0;
				for (let K = U.length - 1; K >= 0; K--) {
					const j = ne(U[K], H++);
					if (j !== null) V += j;
					else throw new Error(`invalid octal ${U}`);
				}
				function ne(K, j) {
					let ce = null;
					const oe = K.charCodeAt(0);
					if (oe >= k[0] && oe <= k[8]) ce = oe - k[0];
					else throw new Error(`invalid char at [${K}]`);
					return ce *= Math.pow(8, j), ce;
				}
				return V;
			}, ue = (U) => U.replace(/\[/g, "\\[").replace(/\]/g, "\\]").replace(/\(/g, "\\(").replace(/\)/g, "\\)").replace(/\|/g, "\\|"), Se = (U) => U.replace(/\\([\sA-Za-z\\]|[0-7]{1,3})/g, function(V, H) {
				switch (H) {
					case "\\": return "\\";
					case "0": return "\0";
					default: return /^\w$/.test(H) ? Oe(H) : /^\s$/.test(H) ? H : /([0-7]{1,3})/.test(H) ? Xe(H) : V;
				}
			});
			function Xe(U) {
				const V = ie(U);
				return String.fromCharCode(V);
			}
			function Oe(U) {
				switch (U.toLowerCase()) {
					case "b": return "\b";
					case "f": return "\f";
					case "n": return `
`;
					case "r": return "\r";
					case "t": return "	";
					case "v": return "\v";
					default: return U;
				}
			}
			const be = function(U, V, H, ne) {
				let K = E, j = `(${H})`;
				if (ne === "STR" && V.trim().length > 0) {
					const cr = ue(U), _r = ue(V) + "[\\w\\W]*";
					cr.length && (K = K.replace(new RegExp(cr), "")), K = K.replace(new RegExp(_r), "");
				} else j = ue(U) + j;
				const ce = K.match(new RegExp(j));
				if (!ce) return null;
				const oe = ce[1];
				return E = E.substr(E.indexOf(oe)).replace(oe, "").replace(V, ""), oe;
			}, Fr = function(U, V) {
				const H = be(U, V, "[-]?[A-Za-z0-9]+");
				return H ? H[0] === "0" ? H[1] === "x" || H[1] === "X" ? te(H) : ie(H) : parseInt(H, 10) : null;
			}, yr = function(U, V) {
				const H = be(U, V, "[-]?[0-9]+[.]?[0-9]*");
				return parseFloat(H);
			}, qe = function(U, V) {
				const H = be(U, V, "[A-Za-z0-9]+");
				return te(H);
			}, Is = function(U, V) {
				const H = be(U, V, "[A-Za-z0-9]+");
				return ie(H);
			}, Ls = function(U, V) {
				let H = be(U, V, "([\\w\\]=-]|\\S[^\\][^\\ ])+(\\\\[\\w\\ ][\\w\\:]*)*", "STR");
				return /\\/.test(H) && (H = Se(H)), H;
			}, Jr = function(U, V) {
				let H = be(U, V, ".", "STR");
				return /\\/.test(H) && (H = Se(H)), H;
			}, mr = function(U, V) {
				let H = be(U, V, `[^
\r]*`);
				return /\\/.test(H) && (H = Se(H)), H;
			}, Ds = function(U) {
				const V = U.match(/%[A-Za-z]+/), H = U.match(/[^%]*/);
				if (!V) return null;
				const ne = V[0];
				let K;
				H ? K = H[0] : K = null;
				const j = U.substr(U.indexOf(ne) + ne.length);
				let ce;
				switch (ne) {
					case "%d":
					case "%ld":
					case "%llu":
					case "%lu":
					case "%u":
						ce = Fr(K, j);
						break;
					case "%c":
						ce = Jr(K, j);
						break;
					case "%s":
						ce = Ls(K, j);
						break;
					case "%S":
						ce = mr(K, j);
						break;
					case "%x":
					case "%X":
						ce = qe(K, j);
						break;
					case "%o":
					case "%O":
						ce = Is(K, j);
						break;
					case "%f":
						ce = yr(K, j);
						break;
					default: throw new Error("Unknown type \"" + ne + "\"");
				}
				return ce;
			}, Br = function(U, V) {
				try {
					let H;
					if (l.isNormalPointerType(U)) return l.isNumericType(U.t.targetType) ? (H = l.val(U.t.targetType, V, !0), U.v.target.v = H.v) : (H = l.val(U.t.targetType, V.charCodeAt(0), !0), U.v.target.v = H.v);
					if (l.isArrayType(U)) {
						const ne = l.makeCharArrayFromString(V);
						return ne.v.target.length > U.v.target.length ? l.raiseException("Not enough memory on pointer") : F(0, ne.v.target.length, !0).map((K) => (() => {
							try {
								return U.v.target[K] = ne.v.target[K];
							} catch {
								return l.raiseException("Not enough memory on pointer");
							}
						})());
					} else return l.raiseException("Invalid Pointer Type");
				} catch {
					return l.raiseException("Memory overflow");
				}
			}, Ge = function(U) {
				const V = /* @__PURE__ */ new RegExp("[^%]*%[A-Za-z][^%]*", "g"), H = U.match(V);
				return Array.from(H).map((ne) => Ds(ne));
			}, Ps = function(U, V, H, ...ne) {
				let K;
				const j = U.getStringFromCharArray(H), ce = Ge(j);
				for (let oe = 0; oe < ce.length; oe++) K = ce[oe], Br(ne[oe], K);
				return U.val(U.intTypeLiteral, ce.length);
			};
			l.regFunc(Ps, "global", "scanf", [u, "?"], l.intTypeLiteral);
			const hs = function(U, V, H, ne, ...K) {
				let j;
				const ce = U.getStringFromCharArray(ne), oe = U.getStringFromCharArray(H), cr = E;
				E = oe;
				const _r = Ge(ce);
				for (let Ce = 0; Ce < _r.length; Ce++) j = _r[Ce], Br(K[Ce], j);
				return E = cr, U.val(U.intTypeLiteral, _r.length);
			};
			return l.regFunc(hs, "global", "sscanf", [
				u,
				u,
				"?"
			], l.intTypeLiteral);
		} };
	})), require_cstdlib = __commonJSMin(((exports, module) => {
		module.exports = { load(rt) {
			let m_w = 123456789, m_z = 987654321;
			const mask = 4294967295, seed = (e) => m_w = e, random = function() {
				return m_z = 36969 * (m_z & 65535) + (m_z >> 16) & mask, m_w = 18e3 * (m_w & 65535) + (m_w >> 16) & mask, ((m_z << 16) + m_w & mask) / 4294967296 + .5;
			}, pchar = rt.normalPointerType(rt.charTypeLiteral), _atof = function(e, r, p) {
				if (e.isStringType(p.t)) {
					const i = e.getStringFromCharArray(p), n = Number.parseFloat(i);
					return e.val(e.floatTypeLiteral, n);
				} else return e.raiseException("argument is not a string");
			};
			rt.regFunc(_atof, "global", "atof", [pchar], rt.floatTypeLiteral);
			const _atoi = function(e, r, p) {
				if (e.isStringType(p.t)) {
					const i = e.getStringFromCharArray(p), n = Number.parseInt(i, 10);
					return e.val(e.intTypeLiteral, n);
				} else return e.raiseException("argument is not a string");
			};
			rt.regFunc(_atoi, "global", "atoi", [pchar], rt.intTypeLiteral);
			const _atol = function(e, r, p) {
				if (e.isStringType(p.t)) {
					const i = e.getStringFromCharArray(p), n = Number.parseInt(i, 10);
					return e.val(e.longTypeLiteral, n);
				} else return e.raiseException("argument is not a string");
			};
			rt.regFunc(_atol, "global", "atol", [pchar], rt.longTypeLiteral), rt.scope[0].variables.RAND_MAX == null && (rt.scope[0].variables.RAND_MAX = rt.val(rt.intTypeLiteral, 2147483647));
			const _rand = function(e, r) {
				const p = Math.floor(random() * (e.scope[0].variables.RAND_MAX.v + 1));
				return e.val(e.intTypeLiteral, p);
			};
			rt.regFunc(_rand, "global", "rand", [], rt.intTypeLiteral);
			const _srand = (e, r, p) => seed(p.v);
			rt.regFunc(_srand, "global", "srand", [rt.unsignedintTypeLiteral], rt.voidTypeLiteral);
			const _system = function(rt, _this, command) {
				if (command === rt.nullPointer) return rt.val(rt.intTypeLiteral, 1);
				if (rt.isStringType(command)) {
					const s = rt.getStringFromCharArray(command);
					try {
						const ret = eval(s);
						return ret != null && console.log(ret), rt.val(rt.intTypeLiteral, 1);
					} catch (e) {
						return rt.val(rt.intTypeLiteral, 0);
					}
				} else return rt.raiseException("command is not a string");
			};
			rt.regFunc(_system, "global", "system", [pchar], rt.intTypeLiteral), rt.scope[0].variables.NULL = rt.nullPointer;
			function binary_search(e, r, p) {
				if (r.length === 0) return !1;
				const i = Math.floor(r.length / 2), n = p(e, r[i], i);
				return n === 0 ? i : n > 0 ? binary_search(e, r.slice(i + 1, +r.length + 1 || void 0), p) : binary_search(e, r.slice(0, +(i - 1) + 1 || void 0), p);
			}
			const _bsearch = function(e, r, p, i, n, $, F) {
				if (e.isArrayType(i)) {
					const l = i.v.target, E = binary_search(p, l, function(L, h, y) {
						const T = i.t, m = e.makeArrayPointerValue(l, y), O = e.val(T, m);
						return F.v.target.v.target(e, null, L, O).v;
					});
					return E === !1 ? e.nullPointer : e.val(i.t, e.makeArrayPointerValue(l, E));
				} else return e.raiseException("base must be an array");
			}, cmpType = rt.functionPointerType(rt.intTypeLiteral, [rt.voidPointerType, rt.voidPointerType]);
			rt.regFunc(_bsearch, "global", "bsearch", [
				rt.voidPointerType,
				rt.voidPointerType,
				rt.intTypeLiteral,
				rt.intTypeLiteral,
				cmpType
			], rt.voidPointerType);
			const _qsort = function(e, r, p, i, n, $) {
				if (e.isArrayType(p)) {
					const F = p.v.target;
					for (let u = 0; u < F.length; u++) {
						const f = F[u];
						f.arrayIndex = u;
					}
					const l = function(u, f) {
						const E = p.t, L = e.makeArrayPointerValue(F, f.arrayIndex), h = e.makeArrayPointerValue(F, u.arrayIndex), y = e.val(E, L), T = e.val(E, L);
						return $.v.target.v.target(e, null, T, y).v;
					};
					F.sort(l);
					return;
				} else return e.raiseException("base must be an array");
			};
			rt.regFunc(_qsort, "global", "qsort", [
				rt.voidPointerType,
				rt.intTypeLiteral,
				rt.intTypeLiteral,
				cmpType
			], rt.voidTypeLiteral);
			const _abs = (e, r, p) => e.val(e.intTypeLiteral, Math.abs(p.v));
			rt.regFunc(_abs, "global", "abs", [rt.intTypeLiteral], rt.intTypeLiteral);
			const _div = function(e, r, p, i) {
				i.v === 0 && e.raiseException("divided by zero");
				const n = e.val(e.intTypeLiteral, Math.floor(p.v / i.v)), $ = e.val(e.intTypeLiteral, p.v % i.v);
				return {
					t: div_t_t,
					v: { members: {
						quot: n,
						rem: $
					} }
				};
			}, div_t_t = rt.newClass("div_t", [{
				type: rt.intTypeLiteral,
				name: "quot"
			}, {
				type: rt.intTypeLiteral,
				name: "rem"
			}]);
			rt.regFunc(_div, "global", "div", [rt.intTypeLiteral, rt.intTypeLiteral], div_t_t);
			const _labs = (e, r, p) => e.val(e.longTypeLiteral, Math.abs(p.v));
			rt.regFunc(_labs, "global", "labs", [rt.longTypeLiteral], rt.longTypeLiteral);
			const _ldiv = function(e, r, p, i) {
				i.v === 0 && e.raiseException("divided by zero");
				const n = e.val(e.longTypeLiteral, Math.floor(p.v / i.v)), $ = e.val(e.longTypeLiteral, p.v % i.v);
				return {
					t: ldiv_t_t,
					v: { members: {
						quot: n,
						rem: $
					} }
				};
			}, ldiv_t_t = rt.newClass("ldiv_t", [{
				type: rt.longTypeLiteral,
				name: "quot"
			}, {
				type: rt.longTypeLiteral,
				name: "rem"
			}]);
			return rt.regFunc(_ldiv, "global", "ldiv", [rt.longTypeLiteral, rt.longTypeLiteral], ldiv_t_t);
		} };
	})), require_ctime = __commonJSMin(((e, r) => {
		r.exports = { load(p) {
			const i = function(n, $, F) {
				const l = Math.floor(Date.now() / 1e3);
				return n.val(n.intTypeLiteral, l);
			};
			return p.regFunc(i, "global", "time", [p.longTypeLiteral], p.longTypeLiteral);
		} };
	})), require_iomanip = __commonJSMin(((e, r) => {
		r.exports = { load(p) {
			const i = p.newClass("iomanipulator", []), n = p.simpleType("ostream"), $ = (E, L, h) => ({
				t: i,
				v: {
					name: "setprecision",
					f(y) {
						y.setprecision = h.v;
					}
				},
				left: !1
			});
			p.regFunc($, "global", "setprecision", [p.intTypeLiteral], i);
			const F = {
				t: i,
				v: {
					name: "fixed",
					f(E) {
						E.fixed = !0;
					}
				}
			};
			p.scope[0].variables.fixed = F;
			const l = (E, L, h) => ({
				t: i,
				v: {
					name: "setw",
					f(y) {
						y.setw = h.v;
					}
				}
			});
			p.regFunc(l, "global", "setw", [p.intTypeLiteral], i);
			const u = (E, L, h) => ({
				t: i,
				v: {
					name: "setfill",
					f(y) {
						y.setfill = String.fromCharCode(h.v);
					}
				}
			});
			p.regFunc(u, "global", "setfill", [p.charTypeLiteral], i);
			const f = function(E, L, h) {
				return L.manipulators || (L.manipulators = {
					config: {},
					active: {},
					use(y) {
						let T;
						if (E.isNumericType(y) && E.isFloatType(y)) if (this.active.fixed) {
							const m = this.active.setprecision != null ? this.config.setprecision : 6;
							T = y.v.toFixed(m);
						} else this.active.setprecision != null && (T = y.v.toPrecision(this.config.setprecision).replace(/0+$/, ""));
						if (this.active.setw != null) {
							let m;
							if (this.active.setfill != null ? m = this.config.setfill : m = " ", !(E.isTypeEqualTo(y.t, E.charTypeLiteral) && (y.v === 10 || y.v === 13))) {
								T || (T = E.isPrimitiveType(y) ? y.t.name.indexOf("char") >= 0 ? String.fromCharCode(y.v) : y.t.name === "bool" ? y.v ? "1" : "0" : y.v.toString() : E.isStringType(y) ? E.getStringFromCharArray(y) : E.raiseException("<< operator in ostream cannot accept " + E.makeTypeString(y.t)));
								for (let O = 0, M = this.config.setw - T.length; O < M; O++) T = m + T;
								delete this.active.setw;
							}
						}
						return T != null ? E.makeCharArrayFromString(T) : y;
					}
				}), h.v.f(L.manipulators.config), L.manipulators.active[h.v.name] = h.v.f, L;
			};
			p.regOperator(f, n, "<<", [i], n);
		} };
	})), require_dummy_class_foo = __commonJSMin(((e, r) => {
		r.exports = { load(p) {
			const i = p.newClass("Foo", [{
				name: "x",
				type: p.intTypeLiteral,
				initialize(F, l) {
					return F.val(F.intTypeLiteral, 2, !0);
				}
			}, {
				name: "y",
				type: p.intTypeLiteral,
				initialize(F, l) {
					return F.val(F.intTypeLiteral, -2, !0);
				}
			}]), n = p.getTypeSignature(i);
			p.types[n].father = "object";
			const $ = function(F, l, u) {
				const f = l.v.members.x.v + u.v;
				return F.val(F.intTypeLiteral, f, !1);
			};
			return p.regFunc($, i, "plusX", [p.intTypeLiteral], p.intTypeLiteral);
		} };
	})), require_launcher = __commonJSMin(((e) => {
		Object.defineProperty(e, "__esModule", { value: !0 });
		const r = require_rt(), p = require_interpreter(), i = require_ast(), n = require_preprocessor(), $ = require_debugger(), F = require_PEGUtil(), l = {
			iostream: require_iostream(),
			cctype: require_cctype(),
			cstring: require_cstring(),
			cmath: require_cmath(),
			cstdio: require_cstdio(),
			cstdlib: require_cstdlib(),
			ctime: require_ctime(),
			iomanip: require_iomanip(),
			foo: require_dummy_class_foo()
		}, u = {
			"ctype.h": "cctype",
			"string.h": "cstring",
			"math.h": "cmath",
			"stdio.h": "cstdio",
			"stdlib.h": "cstdlib",
			"time.h": "ctime"
		};
		for (const E of Object.keys(u)) l[E] = l[u[E]];
		function f(E, L, h) {
			let y, T = L.toString();
			const m = {
				stdio: {
					drain() {
						const te = T;
						return T = null, te;
					},
					write(te) {
						process.stdout.write(te);
					}
				},
				includes: this.includes,
				unsigned_overflow: "error"
			};
			r.mergeConfig(m, h);
			const O = new r.CRuntime(m);
			E = E.toString();
			const M = E;
			E = n.parse(O, E);
			const W = new $.default(E, M), Q = F.parse(i, E);
			if (Q.error != null) throw new Error(`ERROR: Parsing Failure:
` + F.errorMessage(Q.error, !0));
			const Z = new p.Interpreter(O).run(Q.ast, E);
			for (; y = Z.next(), !y.done;);
			const k = O.getFunc("global", "main", [])(O, null);
			if (m.debug) return W.start(O, k), W;
			{
				const te = Date.now();
				for (; y = k.next(), !y.done;) if (m.maxTimeout && Date.now() - te > m.maxTimeout) throw new Error("Time limit exceeded.");
				return y.value.v;
			}
		}
		e.default = {
			includes: l,
			run: f
		};
	})), import_launcher = __toESM(require_launcher(), 1);
	function createOutput(e) {
		let p = 0, i = 0, n = "", $ = !1;
		const F = () => {
			n && e({
				type: "output",
				text: n,
				error: $
			}), n = "", i = Date.now();
		};
		return {
			write(l, u = !1) {
				if (p >= 2e5) return;
				u !== $ && (F(), $ = u);
				const f = l.slice(0, 2e5 - p);
				p += f.length, n += f, p >= 2e5 && (n += `
[Output is too long; the rest is not shown.]
`), (p >= 2e5 || n.length > 8192 || Date.now() - i > 60) && F();
			},
			end(l) {
				F(), e({
					type: "exit",
					code: l
				});
			}
		};
	}
	const { run, includes } = import_launcher.default.default ?? import_launcher.default;
	self.onmessage = ({ data: e }) => {
		const r = createOutput((p) => self.postMessage(p));
		try {
			const p = run.call({ includes }, e.code, e.input, {
				stdio: { write: (i) => r.write(i) },
				unsigned_overflow: "warn"
			});
			r.end(p ?? 0);
		} catch (p) {
			r.write(`${p?.message ?? p}
`, !0), r.end(1);
		}
	}, self.postMessage({ type: "ready" });
})();
