(function() {
	var __create = Object.create, __defProp = Object.defineProperty, __getOwnPropDesc = Object.getOwnPropertyDescriptor, __getOwnPropNames = Object.getOwnPropertyNames, __getProtoOf = Object.getPrototypeOf, __hasOwnProp = Object.prototype.hasOwnProperty, __esmMin = (e, r, p) => () => {
		if (p) throw p[0];
		try {
			return e && (r = e(e = 0)), r;
		} catch (i) {
			throw p = [i], i;
		}
	}, __commonJSMin = (e, r) => () => (r || (e((r = { exports: {} }).exports, r, r.exports), e = null), r.exports), __exportAll = (e, r) => {
		let p = Object.setPrototypeOf({}, null);
		for (var i in e) __defProp(p, i, {
			get: e[i],
			enumerable: !0
		});
		return r & 1 || __defProp(p, Symbol.toStringTag, { value: "Module" }), r & 2 ? p : Object.preventExtensions(p);
	}, __copyProps = (e, r, p, i) => {
		if (r && typeof r == "object" || typeof r == "function") for (let t of __getOwnPropNames(r)) !__hasOwnProp.call(e, t) && t !== p && (i = __getOwnPropDesc(r, t), __defProp(e, t, {
			get: i && i.get && !i.configurable ? i.get : () => r[t],
			enumerable: !i || i.enumerable
		}));
		return e;
	}, __toESM = (e, r, p) => (p = e != null ? __create(__getProtoOf(e)) : {}, __copyProps(r || !e || !e.__esModule || !__hasOwnProp.call(e, "default") ? __defProp(p, "default", {
		value: e,
		enumerable: !0
	}) : p, e)), __toCommonJS = (e) => __hasOwnProp.call(e, "module.exports") ? e["module.exports"] : __copyProps(__defProp({}, "__esModule", { value: !0 }), e), __requireESM = (() => {
		var e = /* @__PURE__ */ new WeakMap();
		return (r) => {
			var p = e.get(r);
			return p || (p = __toCommonJS(r), e.set(r, p), p);
		};
	})(), require_lodash = __commonJSMin(((e, r, p) => {
		var i;
		(function() {
			var t, $ = "4.18.1", F = 200, l = "Unsupported core-js use. Try https://npms.io/search?q=ponyfill.", u = "Expected a function", f = "Invalid `variable` option passed into `_.template`", E = "Invalid `imports` option passed into `_.template`", L = "__lodash_hash_undefined__", h = 500, v = "__lodash_placeholder__", T = 1, m = 2, w = 4, U = 1, G = 2, q = 1, Y = 2, J = 4, oe = 8, ne = 16, Fe = 32, Ce = 64, Oe = 128, Se = 256, _e = 512, Ar = 30, Tr = "...", Ke = 800, Ps = 16, bp = 1, hs = 2, ds = 3, Er = 1 / 0, sr = 0x1fffffffffffff, Cp = 17976931348623157e292, Xr = NaN, Je = 0xffffffff, M = Je - 1, X = Je >>> 1, H = [
				["ary", Oe],
				["bind", q],
				["bindKey", Y],
				["curry", oe],
				["curryRight", ne],
				["flip", _e],
				["partial", Fe],
				["partialRight", Ce],
				["rearg", Se]
			], se = "[object Arguments]", V = "[object Array]", pe = "[object AsyncFunction]", te = "[object Boolean]", ce = "[object Date]", Hr = "[object DOMException]", cr = "[object Error]", Ir = "[object Function]", Vi = "[object GeneratorFunction]", ir = "[object Map]", cp = "[object Number]", _n = "[object Null]", Lr = "[object Object]", ki = "[object Promise]", Tn = "[object Proxy]", up = "[object RegExp]", gr = "[object Set]", lp = "[object String]", wp = "[object Symbol]", xn = "[object Undefined]", fp = "[object WeakMap]", Sn = "[object WeakSet]", Fp = "[object ArrayBuffer]", Zr = "[object DataView]", vs = "[object Float32Array]", ys = "[object Float64Array]", ms = "[object Int8Array]", _s = "[object Int16Array]", Ts = "[object Int32Array]", xs = "[object Uint8Array]", Ss = "[object Uint8ClampedArray]", bs = "[object Uint16Array]", Cs = "[object Uint32Array]", bn = /\b__p \+= '';/g, Cn = /\b(__p \+=) '' \+/g, wn = /(__e\(.*?\)|\b__t\)) \+\n'';/g, Ki = /&(?:amp|lt|gt|quot|#39);/g, Ji = /[&<>"']/g, Rn = RegExp(Ki.source), On = RegExp(Ji.source), Nn = /<%-([\s\S]+?)%>/g, Mn = /<%([\s\S]+?)%>/g, Xi = /<%=([\s\S]+?)%>/g, Un = /\.|\[(?:[^[\]]*|(["'])(?:(?!\1)[^\\]|\\.)*?\1)\]/, Bn = /^\w*$/, Hn = /[^.[\]]+|\[(?:(-?\d+(?:\.\d+)?)|(["'])((?:(?!\2)[^\\]|\\.)*?)\2)\]|(?=(?:\.|\[\])(?:\.|\[\]|$))/g, ws = /[\\^$.*+?()[\]{}|]/g, Wn = RegExp(ws.source), Rs = /^\s+/, zn = /\s/, qn = /\{(?:\n\/\* \[wrapped with .+\] \*\/)?\n?/, Gn = /\{\n\/\* \[wrapped with (.+)\] \*/, Qn = /,? & /, Vn = /[^\x00-\x2f\x3a-\x40\x5b-\x60\x7b-\x7f]+/g, Zi = /[()=,{}\[\]\/\s]/, kn = /\\(\\)?/g, Kn = /\$\{([^\\}]*(?:\\.[^\\}]*)*)\}/g, Yi = /\w*$/, Jn = /^[-+]0x[0-9a-f]+$/i, Xn = /^0b[01]+$/i, Zn = /^\[object .+?Constructor\]$/, Yn = /^0o[0-7]+$/i, jn = /^(?:0|[1-9]\d*)$/, e$ = /[\xc0-\xd6\xd8-\xf6\xf8-\xff\u0100-\u017f]/g, Rp = /($^)/, r$ = /['\n\r\u2028\u2029\\]/g, Op = "\\ud800-\\udfff", ji = "\\u0300-\\u036f\\ufe20-\\ufe2f\\u20d0-\\u20ff", eg = "\\u2700-\\u27bf", rg = "a-z\\xdf-\\xf6\\xf8-\\xff", pg = "A-Z\\xc0-\\xd6\\xd8-\\xde", sg = "\\ufe0e\\ufe0f", ig = "\\xac\\xb1\\xd7\\xf7\\x00-\\x2f\\x3a-\\x40\\x5b-\\x60\\x7b-\\xbf\\u2000-\\u206f \\t\\x0b\\f\\xa0\\ufeff\\n\\r\\u2028\\u2029\\u1680\\u180e\\u2000\\u2001\\u2002\\u2003\\u2004\\u2005\\u2006\\u2007\\u2008\\u2009\\u200a\\u202f\\u205f\\u3000", Os = "['’]", p$ = "[" + Op + "]", gg = "[" + ig + "]", Np = "[" + ji + "]", tg = "\\d+", s$ = "[" + eg + "]", ng = "[" + rg + "]", $g = "[^" + Op + ig + tg + eg + rg + pg + "]", Ns = "\\ud83c[\\udffb-\\udfff]", i$ = "(?:" + Np + "|" + Ns + ")", ag = "[^" + Op + "]", Ms = "(?:\\ud83c[\\udde6-\\uddff]){2}", Us = "[\\ud800-\\udbff][\\udc00-\\udfff]", Yr = "[" + pg + "]", og = "\\u200d", cg = "(?:" + ng + "|" + $g + ")", g$ = "(?:" + Yr + "|" + $g + ")", ug = "(?:" + Os + "(?:d|ll|m|re|s|t|ve))?", lg = "(?:" + Os + "(?:D|LL|M|RE|S|T|VE))?", fg = i$ + "?", Fg = "[" + sg + "]?", t$ = "(?:" + og + "(?:" + [
				ag,
				Ms,
				Us
			].join("|") + ")" + Fg + fg + ")*", n$ = "\\d*(?:1st|2nd|3rd|(?![123])\\dth)(?=\\b|[A-Z_])", $$ = "\\d*(?:1ST|2ND|3RD|(?![123])\\dTH)(?=\\b|[a-z_])", Ag = Fg + fg + t$, a$ = "(?:" + [
				s$,
				Ms,
				Us
			].join("|") + ")" + Ag, o$ = "(?:" + [
				ag + Np + "?",
				Np,
				Ms,
				Us,
				p$
			].join("|") + ")", c$ = RegExp(Os, "g"), u$ = RegExp(Np, "g"), Bs = RegExp(Ns + "(?=" + Ns + ")|" + o$ + Ag, "g"), l$ = RegExp([
				Yr + "?" + ng + "+" + ug + "(?=" + [
					gg,
					Yr,
					"$"
				].join("|") + ")",
				g$ + "+" + lg + "(?=" + [
					gg,
					Yr + cg,
					"$"
				].join("|") + ")",
				Yr + "?" + cg + "+" + ug,
				Yr + "+" + lg,
				$$,
				n$,
				tg,
				a$
			].join("|"), "g"), f$ = RegExp("[" + og + Op + ji + sg + "]"), F$ = /[a-z][A-Z]|[A-Z]{2}[a-z]|[0-9][a-zA-Z]|[a-zA-Z][0-9]|[^a-zA-Z0-9 ]/, A$ = [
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
			], E$ = -1, Le = {};
			Le[vs] = Le[ys] = Le[ms] = Le[_s] = Le[Ts] = Le[xs] = Le[Ss] = Le[bs] = Le[Cs] = !0, Le[se] = Le[V] = Le[Fp] = Le[te] = Le[Zr] = Le[ce] = Le[cr] = Le[Ir] = Le[ir] = Le[cp] = Le[Lr] = Le[up] = Le[gr] = Le[lp] = Le[fp] = !1;
			var Ie = {};
			Ie[se] = Ie[V] = Ie[Fp] = Ie[Zr] = Ie[te] = Ie[ce] = Ie[vs] = Ie[ys] = Ie[ms] = Ie[_s] = Ie[Ts] = Ie[ir] = Ie[cp] = Ie[Lr] = Ie[up] = Ie[gr] = Ie[lp] = Ie[wp] = Ie[xs] = Ie[Ss] = Ie[bs] = Ie[Cs] = !0, Ie[cr] = Ie[Ir] = Ie[fp] = !1;
			var I$ = {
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
			}, L$ = {
				"&": "&amp;",
				"<": "&lt;",
				">": "&gt;",
				"\"": "&quot;",
				"'": "&#39;"
			}, D$ = {
				"&amp;": "&",
				"&lt;": "<",
				"&gt;": ">",
				"&quot;": "\"",
				"&#39;": "'"
			}, P$ = {
				"\\": "\\",
				"'": "'",
				"\n": "n",
				"\r": "r",
				"\u2028": "u2028",
				"\u2029": "u2029"
			}, h$ = parseFloat, d$ = parseInt, Eg = typeof global == "object" && global && global.Object === Object && global, v$ = typeof self == "object" && self && self.Object === Object && self, Te = Eg || v$ || Function("return this")(), Hs = typeof e == "object" && e && !e.nodeType && e, Wr = Hs && typeof r == "object" && r && !r.nodeType && r, Ig = Wr && Wr.exports === Hs, Ws = Ig && Eg.process, Xe = (function() {
				try {
					return Wr && Wr.require && Wr.require("util").types || Ws && Ws.binding && Ws.binding("util");
				} catch {}
			})(), Lg = Xe && Xe.isArrayBuffer, Dg = Xe && Xe.isDate, Pg = Xe && Xe.isMap, hg = Xe && Xe.isRegExp, dg = Xe && Xe.isSet, vg = Xe && Xe.isTypedArray;
			function qe(x, R, C) {
				switch (C.length) {
					case 0: return x.call(R);
					case 1: return x.call(R, C[0]);
					case 2: return x.call(R, C[0], C[1]);
					case 3: return x.call(R, C[0], C[1], C[2]);
				}
				return x.apply(R, C);
			}
			function y$(x, R, C, z) {
				for (var j = -1, ue = x == null ? 0 : x.length; ++j < ue;) {
					var ye = x[j];
					R(z, ye, C(ye), x);
				}
				return z;
			}
			function Ge(x, R) {
				for (var C = -1, z = x == null ? 0 : x.length; ++C < z && R(x[C], C, x) !== !1;);
				return x;
			}
			function m$(x, R) {
				for (var C = x == null ? 0 : x.length; C-- && R(x[C], C, x) !== !1;);
				return x;
			}
			function yg(x, R) {
				for (var C = -1, z = x == null ? 0 : x.length; ++C < z;) if (!R(x[C], C, x)) return !1;
				return !0;
			}
			function xr(x, R) {
				for (var C = -1, z = x == null ? 0 : x.length, j = 0, ue = []; ++C < z;) {
					var ye = x[C];
					R(ye, C, x) && (ue[j++] = ye);
				}
				return ue;
			}
			function Mp(x, R) {
				return !!(x != null && x.length) && jr(x, R, 0) > -1;
			}
			function zs(x, R, C) {
				for (var z = -1, j = x == null ? 0 : x.length; ++z < j;) if (C(R, x[z])) return !0;
				return !1;
			}
			function De(x, R) {
				for (var C = -1, z = x == null ? 0 : x.length, j = Array(z); ++C < z;) j[C] = R(x[C], C, x);
				return j;
			}
			function Sr(x, R) {
				for (var C = -1, z = R.length, j = x.length; ++C < z;) x[j + C] = R[C];
				return x;
			}
			function qs(x, R, C, z) {
				var j = -1, ue = x == null ? 0 : x.length;
				for (z && ue && (C = x[++j]); ++j < ue;) C = R(C, x[j], j, x);
				return C;
			}
			function _$(x, R, C, z) {
				var j = x == null ? 0 : x.length;
				for (z && j && (C = x[--j]); j--;) C = R(C, x[j], j, x);
				return C;
			}
			function Gs(x, R) {
				for (var C = -1, z = x == null ? 0 : x.length; ++C < z;) if (R(x[C], C, x)) return !0;
				return !1;
			}
			var T$ = Qs("length");
			function x$(x) {
				return x.split("");
			}
			function S$(x) {
				return x.match(Vn) || [];
			}
			function mg(x, R, C) {
				var z;
				return C(x, function(j, ue, ye) {
					if (R(j, ue, ye)) return z = ue, !1;
				}), z;
			}
			function Up(x, R, C, z) {
				for (var j = x.length, ue = C + (z ? 1 : -1); z ? ue-- : ++ue < j;) if (R(x[ue], ue, x)) return ue;
				return -1;
			}
			function jr(x, R, C) {
				return R === R ? z$(x, R, C) : Up(x, _g, C);
			}
			function b$(x, R, C, z) {
				for (var j = C - 1, ue = x.length; ++j < ue;) if (z(x[j], R)) return j;
				return -1;
			}
			function _g(x) {
				return x !== x;
			}
			function Tg(x, R) {
				var C = x == null ? 0 : x.length;
				return C ? ks(x, R) / C : Xr;
			}
			function Qs(x) {
				return function(R) {
					return R == null ? t : R[x];
				};
			}
			function Vs(x) {
				return function(R) {
					return x == null ? t : x[R];
				};
			}
			function xg(x, R, C, z, j) {
				return j(x, function(ue, ye, Ae) {
					C = z ? (z = !1, ue) : R(C, ue, ye, Ae);
				}), C;
			}
			function C$(x, R) {
				var C = x.length;
				for (x.sort(R); C--;) x[C] = x[C].value;
				return x;
			}
			function ks(x, R) {
				for (var C, z = -1, j = x.length; ++z < j;) {
					var ue = R(x[z]);
					ue !== t && (C = C === t ? ue : C + ue);
				}
				return C;
			}
			function Ks(x, R) {
				for (var C = -1, z = Array(x); ++C < x;) z[C] = R(C);
				return z;
			}
			function w$(x, R) {
				return De(R, function(C) {
					return [C, x[C]];
				});
			}
			function Sg(x) {
				return x && x.slice(0, Rg(x) + 1).replace(Rs, "");
			}
			function Qe(x) {
				return function(R) {
					return x(R);
				};
			}
			function Js(x, R) {
				return De(R, function(C) {
					return x[C];
				});
			}
			function Ap(x, R) {
				return x.has(R);
			}
			function bg(x, R) {
				for (var C = -1, z = x.length; ++C < z && jr(R, x[C], 0) > -1;);
				return C;
			}
			function Cg(x, R) {
				for (var C = x.length; C-- && jr(R, x[C], 0) > -1;);
				return C;
			}
			function R$(x, R) {
				for (var C = x.length, z = 0; C--;) x[C] === R && ++z;
				return z;
			}
			var O$ = Vs(I$), N$ = Vs(L$);
			function M$(x) {
				return "\\" + P$[x];
			}
			function U$(x, R) {
				return x == null ? t : x[R];
			}
			function ep(x) {
				return f$.test(x);
			}
			function B$(x) {
				return F$.test(x);
			}
			function H$(x) {
				for (var R, C = []; !(R = x.next()).done;) C.push(R.value);
				return C;
			}
			function Xs(x) {
				var R = -1, C = Array(x.size);
				return x.forEach(function(z, j) {
					C[++R] = [j, z];
				}), C;
			}
			function wg(x, R) {
				return function(C) {
					return x(R(C));
				};
			}
			function br(x, R) {
				for (var C = -1, z = x.length, j = 0, ue = []; ++C < z;) {
					var ye = x[C];
					(ye === R || ye === v) && (x[C] = v, ue[j++] = C);
				}
				return ue;
			}
			function Bp(x) {
				var R = -1, C = Array(x.size);
				return x.forEach(function(z) {
					C[++R] = z;
				}), C;
			}
			function W$(x) {
				var R = -1, C = Array(x.size);
				return x.forEach(function(z) {
					C[++R] = [z, z];
				}), C;
			}
			function z$(x, R, C) {
				for (var z = C - 1, j = x.length; ++z < j;) if (x[z] === R) return z;
				return -1;
			}
			function q$(x, R, C) {
				for (var z = C + 1; z--;) if (x[z] === R) return z;
				return z;
			}
			function rp(x) {
				return ep(x) ? Q$(x) : T$(x);
			}
			function tr(x) {
				return ep(x) ? V$(x) : x$(x);
			}
			function Rg(x) {
				for (var R = x.length; R-- && zn.test(x.charAt(R)););
				return R;
			}
			var G$ = Vs(D$);
			function Q$(x) {
				for (var R = Bs.lastIndex = 0; Bs.test(x);) ++R;
				return R;
			}
			function V$(x) {
				return x.match(Bs) || [];
			}
			function k$(x) {
				return x.match(l$) || [];
			}
			var Cr = (function x(R) {
				R = R == null ? Te : Cr.defaults(Te.Object(), R, Cr.pick(Te, A$));
				var C = R.Array, z = R.Date, j = R.Error, ue = R.Function, ye = R.Math, Ae = R.Object, Zs = R.RegExp, K$ = R.String, Ze = R.TypeError, Hp = C.prototype, J$ = ue.prototype, pp = Ae.prototype, Wp = R["__core-js_shared__"], zp = J$.toString, le = pp.hasOwnProperty, X$ = 0, Og = (function() {
					var g = /[^.]+$/.exec(Wp && Wp.keys && Wp.keys.IE_PROTO || "");
					return g ? "Symbol(src)_1." + g : "";
				})(), qp = pp.toString, Z$ = zp.call(Ae), Y$ = Te._, j$ = Zs("^" + zp.call(le).replace(ws, "\\$&").replace(/hasOwnProperty|(function).*?(?=\\\()| for .+?(?=\\\])/g, "$1.*?") + "$"), Gp = Ig ? R.Buffer : t, wr = R.Symbol, Qp = R.Uint8Array, Ng = Gp ? Gp.allocUnsafe : t, Vp = wg(Ae.getPrototypeOf, Ae), Mg = Ae.create, Ug = pp.propertyIsEnumerable, kp = Hp.splice, Bg = wr ? wr.isConcatSpreadable : t, Ep = wr ? wr.iterator : t, zr = wr ? wr.toStringTag : t, Kp = (function() {
					try {
						var g = kr(Ae, "defineProperty");
						return g({}, "", {}), g;
					} catch {}
				})(), ea = R.clearTimeout !== Te.clearTimeout && R.clearTimeout, ra = z && z.now !== Te.Date.now && z.now, pa = R.setTimeout !== Te.setTimeout && R.setTimeout, Jp = ye.ceil, Xp = ye.floor, Ys = Ae.getOwnPropertySymbols, sa = Gp ? Gp.isBuffer : t, Hg = R.isFinite, ia = Hp.join, ga = wg(Ae.keys, Ae), me = ye.max, we = ye.min, ta = z.now, na = R.parseInt, Wg = ye.random, $a = Hp.reverse, js = kr(R, "DataView"), Ip = kr(R, "Map"), ei = kr(R, "Promise"), sp = kr(R, "Set"), Lp = kr(R, "WeakMap"), Dp = kr(Ae, "create"), Zp = Lp && new Lp(), ip = {}, aa = Kr(js), oa = Kr(Ip), ca = Kr(ei), ua = Kr(sp), la = Kr(Lp), Yp = wr ? wr.prototype : t, Pp = Yp ? Yp.valueOf : t, zg = Yp ? Yp.toString : t;
				function D(g) {
					if (he(g) && !re(g) && !(g instanceof $e)) {
						if (g instanceof Ye) return g;
						if (le.call(g, "__wrapped__")) return Gt(g);
					}
					return new Ye(g);
				}
				var gp = (function() {
					function g() {}
					return function(n) {
						if (!Pe(n)) return {};
						if (Mg) return Mg(n);
						g.prototype = n;
						var o = new g();
						return g.prototype = t, o;
					};
				})();
				function jp() {}
				function Ye(g, n) {
					this.__wrapped__ = g, this.__actions__ = [], this.__chain__ = !!n, this.__index__ = 0, this.__values__ = t;
				}
				D.templateSettings = {
					escape: Nn,
					evaluate: Mn,
					interpolate: Xi,
					variable: "",
					imports: { _: D }
				}, D.prototype = jp.prototype, D.prototype.constructor = D, Ye.prototype = gp(jp.prototype), Ye.prototype.constructor = Ye;
				function $e(g) {
					this.__wrapped__ = g, this.__actions__ = [], this.__dir__ = 1, this.__filtered__ = !1, this.__iteratees__ = [], this.__takeCount__ = Je, this.__views__ = [];
				}
				function fa() {
					var g = new $e(this.__wrapped__);
					return g.__actions__ = Be(this.__actions__), g.__dir__ = this.__dir__, g.__filtered__ = this.__filtered__, g.__iteratees__ = Be(this.__iteratees__), g.__takeCount__ = this.__takeCount__, g.__views__ = Be(this.__views__), g;
				}
				function Fa() {
					if (this.__filtered__) {
						var g = new $e(this);
						g.__dir__ = -1, g.__filtered__ = !0;
					} else g = this.clone(), g.__dir__ *= -1;
					return g;
				}
				function Aa() {
					var g = this.__wrapped__.value(), n = this.__dir__, o = re(g), A = n < 0, I = o ? g.length : 0, P = xo(0, I, this.__views__), y = P.start, _ = P.end, S = _ - y, N = A ? _ : y - 1, O = this.__iteratees__, B = O.length, W = 0, Q = we(S, this.__takeCount__);
					if (!o || !A && I == S && Q == S) return lt(g, this.__actions__);
					var k = [];
					e: for (; S-- && W < Q;) {
						N += n;
						for (var ee = -1, K = g[N]; ++ee < B;) {
							var Ee = O[ee], ae = Ee.iteratee, Ue = Ee.type, Fr = ae(K);
							if (Ue == hs) K = Fr;
							else if (!Fr) {
								if (Ue == bp) continue e;
								break e;
							}
						}
						k[W++] = K;
					}
					return k;
				}
				$e.prototype = gp(jp.prototype), $e.prototype.constructor = $e;
				function qr(g) {
					var n = -1, o = g == null ? 0 : g.length;
					for (this.clear(); ++n < o;) {
						var A = g[n];
						this.set(A[0], A[1]);
					}
				}
				function Ea() {
					this.__data__ = Dp ? Dp(null) : {}, this.size = 0;
				}
				function Ia(g) {
					var n = this.has(g) && delete this.__data__[g];
					return this.size -= n ? 1 : 0, n;
				}
				function La(g) {
					var n = this.__data__;
					if (Dp) {
						var o = n[g];
						return o === L ? t : o;
					}
					return le.call(n, g) ? n[g] : t;
				}
				function Da(g) {
					var n = this.__data__;
					return Dp ? n[g] !== t : le.call(n, g);
				}
				function Pa(g, n) {
					var o = this.__data__;
					return this.size += this.has(g) ? 0 : 1, o[g] = Dp && n === t ? L : n, this;
				}
				qr.prototype.clear = Ea, qr.prototype.delete = Ia, qr.prototype.get = La, qr.prototype.has = Da, qr.prototype.set = Pa;
				function Dr(g) {
					var n = -1, o = g == null ? 0 : g.length;
					for (this.clear(); ++n < o;) {
						var A = g[n];
						this.set(A[0], A[1]);
					}
				}
				function ha() {
					this.__data__ = [], this.size = 0;
				}
				function da(g) {
					var n = this.__data__, o = es(n, g);
					return o < 0 ? !1 : (o == n.length - 1 ? n.pop() : kp.call(n, o, 1), --this.size, !0);
				}
				function va(g) {
					var n = this.__data__, o = es(n, g);
					return o < 0 ? t : n[o][1];
				}
				function ya(g) {
					return es(this.__data__, g) > -1;
				}
				function ma(g, n) {
					var o = this.__data__, A = es(o, g);
					return A < 0 ? (++this.size, o.push([g, n])) : o[A][1] = n, this;
				}
				Dr.prototype.clear = ha, Dr.prototype.delete = da, Dr.prototype.get = va, Dr.prototype.has = ya, Dr.prototype.set = ma;
				function Pr(g) {
					var n = -1, o = g == null ? 0 : g.length;
					for (this.clear(); ++n < o;) {
						var A = g[n];
						this.set(A[0], A[1]);
					}
				}
				function _a() {
					this.size = 0, this.__data__ = {
						hash: new qr(),
						map: new (Ip || Dr)(),
						string: new qr()
					};
				}
				function Ta(g) {
					var n = us(this, g).delete(g);
					return this.size -= n ? 1 : 0, n;
				}
				function xa(g) {
					return us(this, g).get(g);
				}
				function Sa(g) {
					return us(this, g).has(g);
				}
				function ba(g, n) {
					var o = us(this, g), A = o.size;
					return o.set(g, n), this.size += o.size == A ? 0 : 1, this;
				}
				Pr.prototype.clear = _a, Pr.prototype.delete = Ta, Pr.prototype.get = xa, Pr.prototype.has = Sa, Pr.prototype.set = ba;
				function Gr(g) {
					var n = -1, o = g == null ? 0 : g.length;
					for (this.__data__ = new Pr(); ++n < o;) this.add(g[n]);
				}
				function Ca(g) {
					return this.__data__.set(g, L), this;
				}
				function wa(g) {
					return this.__data__.has(g);
				}
				Gr.prototype.add = Gr.prototype.push = Ca, Gr.prototype.has = wa;
				function nr(g) {
					var n = this.__data__ = new Dr(g);
					this.size = n.size;
				}
				function Ra() {
					this.__data__ = new Dr(), this.size = 0;
				}
				function Oa(g) {
					var n = this.__data__, o = n.delete(g);
					return this.size = n.size, o;
				}
				function Na(g) {
					return this.__data__.get(g);
				}
				function Ma(g) {
					return this.__data__.has(g);
				}
				function Ua(g, n) {
					var o = this.__data__;
					if (o instanceof Dr) {
						var A = o.__data__;
						if (!Ip || A.length < 199) return A.push([g, n]), this.size = ++o.size, this;
						o = this.__data__ = new Pr(A);
					}
					return o.set(g, n), this.size = o.size, this;
				}
				nr.prototype.clear = Ra, nr.prototype.delete = Oa, nr.prototype.get = Na, nr.prototype.has = Ma, nr.prototype.set = Ua;
				function qg(g, n) {
					var o = re(g), A = !o && Jr(g), I = !o && !A && Ur(g), P = !o && !A && !I && ap(g), y = o || A || I || P, _ = y ? Ks(g.length, K$) : [], S = _.length;
					for (var N in g) (n || le.call(g, N)) && !(y && (N == "length" || I && (N == "offset" || N == "parent") || P && (N == "buffer" || N == "byteLength" || N == "byteOffset") || vr(N, S))) && _.push(N);
					return _;
				}
				function Gg(g) {
					var n = g.length;
					return n ? g[ci(0, n - 1)] : t;
				}
				function Ba(g, n) {
					return ls(Be(g), Qr(n, 0, g.length));
				}
				function Ha(g) {
					return ls(Be(g));
				}
				function ri(g, n, o) {
					(o !== t && !ar(g[n], o) || o === t && !(n in g)) && ur(g, n, o);
				}
				function hp(g, n, o) {
					var A = g[n];
					(!(le.call(g, n) && ar(A, o)) || o === t && !(n in g)) && ur(g, n, o);
				}
				function es(g, n) {
					for (var o = g.length; o--;) if (ar(g[o][0], n)) return o;
					return -1;
				}
				function Wa(g, n, o, A) {
					return Rr(g, function(I, P, y) {
						n(A, I, o(I), y);
					}), A;
				}
				function Qg(g, n) {
					return g && fr(n, xe(n), g);
				}
				function za(g, n) {
					return g && fr(n, We(n), g);
				}
				function ur(g, n, o) {
					n == "__proto__" && Kp ? Kp(g, n, {
						configurable: !0,
						enumerable: !0,
						value: o,
						writable: !0
					}) : g[n] = o;
				}
				function pi(g, n) {
					for (var o = -1, A = n.length, I = C(A), P = g == null; ++o < A;) I[o] = P ? t : Mi(g, n[o]);
					return I;
				}
				function Qr(g, n, o) {
					return g === g && (o !== t && (g = g <= o ? g : o), n !== t && (g = g >= n ? g : n)), g;
				}
				function je(g, n, o, A, I, P) {
					var y, _ = n & T, S = n & m, N = n & w;
					if (o && (y = I ? o(g, A, I, P) : o(g)), y !== t) return y;
					if (!Pe(g)) return g;
					var O = re(g);
					if (O) {
						if (y = bo(g), !_) return Be(g, y);
					} else {
						var B = Re(g), W = B == Ir || B == Vi;
						if (Ur(g)) return At(g, _);
						if (B == Lr || B == se || W && !I) {
							if (y = S || W ? {} : Ot(g), !_) return S ? Lo(g, za(y, g)) : Io(g, Qg(y, g));
						} else {
							if (!Ie[B]) return I ? g : {};
							y = Co(g, B, _);
						}
					}
					P || (P = new nr());
					var Q = P.get(g);
					if (Q) return Q;
					P.set(g, y), cn(g) ? g.forEach(function(ee) {
						y.add(je(ee, n, o, ee, g, P));
					}) : an(g) && g.forEach(function(ee, K) {
						y.set(K, je(ee, n, o, K, g, P));
					});
					var k = O ? t : (N ? S ? hi : Pi : S ? We : xe)(g);
					return Ge(k || g, function(ee, K) {
						k && (K = ee, ee = g[K]), hp(y, K, je(ee, n, o, K, g, P));
					}), y;
				}
				function qa(g) {
					var n = xe(g);
					return function(o) {
						return Vg(o, g, n);
					};
				}
				function Vg(g, n, o) {
					var A = o.length;
					if (g == null) return !A;
					for (g = Ae(g); A--;) {
						var I = o[A], P = n[I], y = g[I];
						if (y === t && !(I in g) || !P(y)) return !1;
					}
					return !0;
				}
				function kg(g, n, o) {
					if (typeof g != "function") throw new Ze(u);
					return xp(function() {
						g.apply(t, o);
					}, n);
				}
				function dp(g, n, o, A) {
					var I = -1, P = Mp, y = !0, _ = g.length, S = [], N = n.length;
					if (!_) return S;
					o && (n = De(n, Qe(o))), A ? (P = zs, y = !1) : n.length >= F && (P = Ap, y = !1, n = new Gr(n));
					e: for (; ++I < _;) {
						var O = g[I], B = o == null ? O : o(O);
						if (O = A || O !== 0 ? O : 0, y && B === B) {
							for (var W = N; W--;) if (n[W] === B) continue e;
							S.push(O);
						} else P(n, B, A) || S.push(O);
					}
					return S;
				}
				var Rr = Pt(lr), Kg = Pt(ii, !0);
				function Ga(g, n) {
					var o = !0;
					return Rr(g, function(A, I, P) {
						return o = !!n(A, I, P), o;
					}), o;
				}
				function rs(g, n, o) {
					for (var A = -1, I = g.length; ++A < I;) {
						var P = g[A], y = n(P);
						if (y != null && (_ === t ? y === y && !ke(y) : o(y, _))) var _ = y, S = P;
					}
					return S;
				}
				function Qa(g, n, o, A) {
					var I = g.length;
					for (o = ie(o), o < 0 && (o = -o > I ? 0 : I + o), A = A === t || A > I ? I : ie(A), A < 0 && (A += I), A = o > A ? 0 : ln(A); o < A;) g[o++] = n;
					return g;
				}
				function Jg(g, n) {
					var o = [];
					return Rr(g, function(A, I, P) {
						n(A, I, P) && o.push(A);
					}), o;
				}
				function be(g, n, o, A, I) {
					var P = -1, y = g.length;
					for (o || (o = Ro), I || (I = []); ++P < y;) {
						var _ = g[P];
						n > 0 && o(_) ? n > 1 ? be(_, n - 1, o, A, I) : Sr(I, _) : A || (I[I.length] = _);
					}
					return I;
				}
				var si = ht(), Xg = ht(!0);
				function lr(g, n) {
					return g && si(g, n, xe);
				}
				function ii(g, n) {
					return g && Xg(g, n, xe);
				}
				function ps(g, n) {
					return xr(n, function(o) {
						return yr(g[o]);
					});
				}
				function Vr(g, n) {
					n = Nr(n, g);
					for (var o = 0, A = n.length; g != null && o < A;) g = g[$r(n[o++])];
					return o && o == A ? g : t;
				}
				function Zg(g, n, o) {
					var A = n(g);
					return re(g) ? A : Sr(A, o(g));
				}
				function Ne(g) {
					return g == null ? g === t ? xn : _n : zr && zr in Ae(g) ? To(g) : Wo(g);
				}
				function gi(g, n) {
					return g > n;
				}
				function Va(g, n) {
					return g != null && le.call(g, n);
				}
				function ka(g, n) {
					return g != null && n in Ae(g);
				}
				function Ka(g, n, o) {
					return g >= we(n, o) && g < me(n, o);
				}
				function ti(g, n, o) {
					for (var A = o ? zs : Mp, I = g[0].length, P = g.length, y = P, _ = C(P), S = 1 / 0, N = []; y--;) {
						var O = g[y];
						y && n && (O = De(O, Qe(n))), S = we(O.length, S), _[y] = !o && (n || I >= 120 && O.length >= 120) ? new Gr(y && O) : t;
					}
					O = g[0];
					var B = -1, W = _[0];
					e: for (; ++B < I && N.length < S;) {
						var Q = O[B], k = n ? n(Q) : Q;
						if (Q = o || Q !== 0 ? Q : 0, !(W ? Ap(W, k) : A(N, k, o))) {
							for (y = P; --y;) {
								var ee = _[y];
								if (!(ee ? Ap(ee, k) : A(g[y], k, o))) continue e;
							}
							W && W.push(k), N.push(Q);
						}
					}
					return N;
				}
				function Ja(g, n, o, A) {
					return lr(g, function(I, P, y) {
						n(A, o(I), P, y);
					}), A;
				}
				function vp(g, n, o) {
					n = Nr(n, g), g = Bt(g, n);
					var A = g == null ? g : g[$r(rr(n))];
					return A == null ? t : qe(A, g, o);
				}
				function Yg(g) {
					return he(g) && Ne(g) == se;
				}
				function Xa(g) {
					return he(g) && Ne(g) == Fp;
				}
				function Za(g) {
					return he(g) && Ne(g) == ce;
				}
				function yp(g, n, o, A, I) {
					return g === n ? !0 : g == null || n == null || !he(g) && !he(n) ? g !== g && n !== n : Ya(g, n, o, A, yp, I);
				}
				function Ya(g, n, o, A, I, P) {
					var y = re(g), _ = re(n), S = y ? V : Re(g), N = _ ? V : Re(n);
					S = S == se ? Lr : S, N = N == se ? Lr : N;
					var O = S == Lr, B = N == Lr, W = S == N;
					if (W && Ur(g)) {
						if (!Ur(n)) return !1;
						y = !0, O = !1;
					}
					if (W && !O) return P || (P = new nr()), y || ap(g) ? Ct(g, n, o, A, I, P) : mo(g, n, S, o, A, I, P);
					if (!(o & U)) {
						var Q = O && le.call(g, "__wrapped__"), k = B && le.call(n, "__wrapped__");
						if (Q || k) {
							var ee = Q ? g.value() : g, K = k ? n.value() : n;
							return P || (P = new nr()), I(ee, K, o, A, P);
						}
					}
					return W ? (P || (P = new nr()), _o(g, n, o, A, I, P)) : !1;
				}
				function ja(g) {
					return he(g) && Re(g) == ir;
				}
				function ni(g, n, o, A) {
					var I = o.length, P = I, y = !A;
					if (g == null) return !P;
					for (g = Ae(g); I--;) {
						var _ = o[I];
						if (y && _[2] ? _[1] !== g[_[0]] : !(_[0] in g)) return !1;
					}
					for (; ++I < P;) {
						_ = o[I];
						var S = _[0], N = g[S], O = _[1];
						if (y && _[2]) {
							if (N === t && !(S in g)) return !1;
						} else {
							var B = new nr();
							if (A) var W = A(N, O, S, g, n, B);
							if (!(W === t ? yp(O, N, 3, A, B) : W)) return !1;
						}
					}
					return !0;
				}
				function jg(g) {
					return !Pe(g) || No(g) ? !1 : (yr(g) ? j$ : Zn).test(Kr(g));
				}
				function eo(g) {
					return he(g) && Ne(g) == up;
				}
				function ro(g) {
					return he(g) && Re(g) == gr;
				}
				function po(g) {
					return he(g) && Ls(g.length) && !!Le[Ne(g)];
				}
				function et(g) {
					return typeof g == "function" ? g : g == null ? ze : typeof g == "object" ? re(g) ? it(g[0], g[1]) : st(g) : yn(g);
				}
				function $i(g) {
					if (!Tp(g)) return ga(g);
					var n = [];
					for (var o in Ae(g)) le.call(g, o) && o != "constructor" && n.push(o);
					return n;
				}
				function so(g) {
					if (!Pe(g)) return Ho(g);
					var n = Tp(g), o = [];
					for (var A in g) A == "constructor" && (n || !le.call(g, A)) || o.push(A);
					return o;
				}
				function ai(g, n) {
					return g < n;
				}
				function pt(g, n) {
					var o = -1, A = He(g) ? C(g.length) : [];
					return Rr(g, function(I, P, y) {
						A[++o] = n(I, P, y);
					}), A;
				}
				function st(g) {
					var n = vi(g);
					return n.length == 1 && n[0][2] ? Mt(n[0][0], n[0][1]) : function(o) {
						return o === g || ni(o, g, n);
					};
				}
				function it(g, n) {
					return mi(g) && Nt(n) ? Mt($r(g), n) : function(o) {
						var A = Mi(o, g);
						return A === t && A === n ? Ui(o, g) : yp(n, A, 3);
					};
				}
				function ss(g, n, o, A, I) {
					g !== n && si(n, function(P, y) {
						if (I || (I = new nr()), Pe(P)) io(g, n, y, o, ss, A, I);
						else {
							var _ = A ? A(Ti(g, y), P, y + "", g, n, I) : t;
							_ === t && (_ = P), ri(g, y, _);
						}
					}, We);
				}
				function io(g, n, o, A, I, P, y) {
					var _ = Ti(g, o), S = Ti(n, o), N = y.get(S);
					if (N) {
						ri(g, o, N);
						return;
					}
					var O = P ? P(_, S, o + "", g, n, y) : t, B = O === t;
					if (B) {
						var W = re(S), Q = !W && Ur(S), k = !W && !Q && ap(S);
						O = S, W || Q || k ? re(_) ? O = _ : de(_) ? O = Be(_) : Q ? (B = !1, O = At(S, !0)) : k ? (B = !1, O = Et(S, !0)) : O = [] : Sp(S) || Jr(S) ? (O = _, Jr(_) ? O = fn(_) : (!Pe(_) || yr(_)) && (O = Ot(S))) : B = !1;
					}
					B && (y.set(S, O), I(O, S, A, P, y), y.delete(S)), ri(g, o, O);
				}
				function gt(g, n) {
					var o = g.length;
					if (o) return n += n < 0 ? o : 0, vr(n, o) ? g[n] : t;
				}
				function tt(g, n, o) {
					n.length ? n = De(n, function(I) {
						return re(I) ? function(P) {
							return Vr(P, I.length === 1 ? I[0] : I);
						} : I;
					}) : n = [ze];
					var A = -1;
					return n = De(n, Qe(Z())), C$(pt(g, function(I, P, y) {
						return {
							criteria: De(n, function(_) {
								return _(I);
							}),
							index: ++A,
							value: I
						};
					}), function(I, P) {
						return Eo(I, P, o);
					});
				}
				function go(g, n) {
					return nt(g, n, function(o, A) {
						return Ui(g, A);
					});
				}
				function nt(g, n, o) {
					for (var A = -1, I = n.length, P = {}; ++A < I;) {
						var y = n[A], _ = Vr(g, y);
						o(_, y) && mp(P, Nr(y, g), _);
					}
					return P;
				}
				function to(g) {
					return function(n) {
						return Vr(n, g);
					};
				}
				function oi(g, n, o, A) {
					var I = A ? b$ : jr, P = -1, y = n.length, _ = g;
					for (g === n && (n = Be(n)), o && (_ = De(g, Qe(o))); ++P < y;) for (var S = 0, N = n[P], O = o ? o(N) : N; (S = I(_, O, S, A)) > -1;) _ !== g && kp.call(_, S, 1), kp.call(g, S, 1);
					return g;
				}
				function $t(g, n) {
					for (var o = g ? n.length : 0, A = o - 1; o--;) {
						var I = n[o];
						if (o == A || I !== P) {
							var P = I;
							vr(I) ? kp.call(g, I, 1) : fi(g, I);
						}
					}
					return g;
				}
				function ci(g, n) {
					return g + Xp(Wg() * (n - g + 1));
				}
				function no(g, n, o, A) {
					for (var I = -1, P = me(Jp((n - g) / (o || 1)), 0), y = C(P); P--;) y[A ? P : ++I] = g, g += o;
					return y;
				}
				function ui(g, n) {
					var o = "";
					if (!g || n < 1 || n > sr) return o;
					do
						n % 2 && (o += g), n = Xp(n / 2), n && (g += g);
					while (n);
					return o;
				}
				function ge(g, n) {
					return xi(Ut(g, n, ze), g + "");
				}
				function $o(g) {
					return Gg(op(g));
				}
				function ao(g, n) {
					var o = op(g);
					return ls(o, Qr(n, 0, o.length));
				}
				function mp(g, n, o, A) {
					if (!Pe(g)) return g;
					n = Nr(n, g);
					for (var I = -1, P = n.length, y = P - 1, _ = g; _ != null && ++I < P;) {
						var S = $r(n[I]), N = o;
						if (S === "__proto__" || S === "constructor" || S === "prototype") return g;
						if (I != y) {
							var O = _[S];
							N = A ? A(O, S, _) : t, N === t && (N = Pe(O) ? O : vr(n[I + 1]) ? [] : {});
						}
						hp(_, S, N), _ = _[S];
					}
					return g;
				}
				var at = Zp ? function(g, n) {
					return Zp.set(g, n), g;
				} : ze, oo = Kp ? function(g, n) {
					return Kp(g, "toString", {
						configurable: !0,
						enumerable: !1,
						value: Hi(n),
						writable: !0
					});
				} : ze;
				function co(g) {
					return ls(op(g));
				}
				function er(g, n, o) {
					var A = -1, I = g.length;
					n < 0 && (n = -n > I ? 0 : I + n), o = o > I ? I : o, o < 0 && (o += I), I = n > o ? 0 : o - n >>> 0, n >>>= 0;
					for (var P = C(I); ++A < I;) P[A] = g[A + n];
					return P;
				}
				function uo(g, n) {
					var o;
					return Rr(g, function(A, I, P) {
						return o = n(A, I, P), !o;
					}), !!o;
				}
				function is(g, n, o) {
					var A = 0, I = g == null ? A : g.length;
					if (typeof n == "number" && n === n && I <= X) {
						for (; A < I;) {
							var P = A + I >>> 1, y = g[P];
							y !== null && !ke(y) && (o ? y <= n : y < n) ? A = P + 1 : I = P;
						}
						return I;
					}
					return li(g, n, ze, o);
				}
				function li(g, n, o, A) {
					var I = 0, P = g == null ? 0 : g.length;
					if (P === 0) return 0;
					n = o(n);
					for (var y = n !== n, _ = n === null, S = ke(n), N = n === t; I < P;) {
						var O = Xp((I + P) / 2), B = o(g[O]), W = B !== t, Q = B === null, k = B === B, ee = ke(B);
						if (y) var K = A || k;
						else N ? K = k && (A || W) : _ ? K = k && W && (A || !Q) : S ? K = k && W && !Q && (A || !ee) : Q || ee ? K = !1 : K = A ? B <= n : B < n;
						K ? I = O + 1 : P = O;
					}
					return we(P, M);
				}
				function ot(g, n) {
					for (var o = -1, A = g.length, I = 0, P = []; ++o < A;) {
						var y = g[o], _ = n ? n(y) : y;
						if (!o || !ar(_, S)) {
							var S = _;
							P[I++] = y === 0 ? 0 : y;
						}
					}
					return P;
				}
				function ct(g) {
					return typeof g == "number" ? g : ke(g) ? Xr : +g;
				}
				function Ve(g) {
					if (typeof g == "string") return g;
					if (re(g)) return De(g, Ve) + "";
					if (ke(g)) return zg ? zg.call(g) : "";
					var n = g + "";
					return n == "0" && 1 / g == -1e400 ? "-0" : n;
				}
				function Or(g, n, o) {
					var A = -1, I = Mp, P = g.length, y = !0, _ = [], S = _;
					if (o) y = !1, I = zs;
					else if (P >= F) {
						var N = n ? null : vo(g);
						if (N) return Bp(N);
						y = !1, I = Ap, S = new Gr();
					} else S = n ? [] : _;
					e: for (; ++A < P;) {
						var O = g[A], B = n ? n(O) : O;
						if (O = o || O !== 0 ? O : 0, y && B === B) {
							for (var W = S.length; W--;) if (S[W] === B) continue e;
							n && S.push(B), _.push(O);
						} else I(S, B, o) || (S !== _ && S.push(B), _.push(O));
					}
					return _;
				}
				function fi(g, n) {
					n = Nr(n, g);
					var o = -1, A = n.length;
					if (!A) return !0;
					for (; ++o < A;) {
						var I = $r(n[o]);
						if (I === "__proto__" && !le.call(g, "__proto__") || (I === "constructor" || I === "prototype") && o < A - 1) return !1;
					}
					var P = Bt(g, n);
					return P == null || delete P[$r(rr(n))];
				}
				function ut(g, n, o, A) {
					return mp(g, n, o(Vr(g, n)), A);
				}
				function gs(g, n, o, A) {
					for (var I = g.length, P = A ? I : -1; (A ? P-- : ++P < I) && n(g[P], P, g););
					return o ? er(g, A ? 0 : P, A ? P + 1 : I) : er(g, A ? P + 1 : 0, A ? I : P);
				}
				function lt(g, n) {
					var o = g;
					return o instanceof $e && (o = o.value()), qs(n, function(A, I) {
						return I.func.apply(I.thisArg, Sr([A], I.args));
					}, o);
				}
				function Fi(g, n, o) {
					var A = g.length;
					if (A < 2) return A ? Or(g[0]) : [];
					for (var I = -1, P = C(A); ++I < A;) for (var y = g[I], _ = -1; ++_ < A;) _ != I && (P[I] = dp(P[I] || y, g[_], n, o));
					return Or(be(P, 1), n, o);
				}
				function ft(g, n, o) {
					for (var A = -1, I = g.length, P = n.length, y = {}; ++A < I;) {
						var _ = A < P ? n[A] : t;
						o(y, g[A], _);
					}
					return y;
				}
				function Ai(g) {
					return de(g) ? g : [];
				}
				function Ei(g) {
					return typeof g == "function" ? g : ze;
				}
				function Nr(g, n) {
					return re(g) ? g : mi(g, n) ? [g] : qt(fe(g));
				}
				var lo = ge;
				function Mr(g, n, o) {
					var A = g.length;
					return o = o === t ? A : o, !n && o >= A ? g : er(g, n, o);
				}
				var Ft = ea || function(g) {
					return Te.clearTimeout(g);
				};
				function At(g, n) {
					if (n) return g.slice();
					var o = g.length, A = Ng ? Ng(o) : new g.constructor(o);
					return g.copy(A), A;
				}
				function Ii(g) {
					var n = new g.constructor(g.byteLength);
					return new Qp(n).set(new Qp(g)), n;
				}
				function fo(g, n) {
					var o = n ? Ii(g.buffer) : g.buffer;
					return new g.constructor(o, g.byteOffset, g.byteLength);
				}
				function Fo(g) {
					var n = new g.constructor(g.source, Yi.exec(g));
					return n.lastIndex = g.lastIndex, n;
				}
				function Ao(g) {
					return Pp ? Ae(Pp.call(g)) : {};
				}
				function Et(g, n) {
					var o = n ? Ii(g.buffer) : g.buffer;
					return new g.constructor(o, g.byteOffset, g.length);
				}
				function It(g, n) {
					if (g !== n) {
						var o = g !== t, A = g === null, I = g === g, P = ke(g), y = n !== t, _ = n === null, S = n === n, N = ke(n);
						if (!_ && !N && !P && g > n || P && y && S && !_ && !N || A && y && S || !o && S || !I) return 1;
						if (!A && !P && !N && g < n || N && o && I && !A && !P || _ && o && I || !y && I || !S) return -1;
					}
					return 0;
				}
				function Eo(g, n, o) {
					for (var A = -1, I = g.criteria, P = n.criteria, y = I.length, _ = o.length; ++A < y;) {
						var S = It(I[A], P[A]);
						if (S) return A >= _ ? S : S * (o[A] == "desc" ? -1 : 1);
					}
					return g.index - n.index;
				}
				function Lt(g, n, o, A) {
					for (var I = -1, P = g.length, y = o.length, _ = -1, S = n.length, N = me(P - y, 0), O = C(S + N), B = !A; ++_ < S;) O[_] = n[_];
					for (; ++I < y;) (B || I < P) && (O[o[I]] = g[I]);
					for (; N--;) O[_++] = g[I++];
					return O;
				}
				function Dt(g, n, o, A) {
					for (var I = -1, P = g.length, y = -1, _ = o.length, S = -1, N = n.length, O = me(P - _, 0), B = C(O + N), W = !A; ++I < O;) B[I] = g[I];
					for (var Q = I; ++S < N;) B[Q + S] = n[S];
					for (; ++y < _;) (W || I < P) && (B[Q + o[y]] = g[I++]);
					return B;
				}
				function Be(g, n) {
					var o = -1, A = g.length;
					for (n || (n = C(A)); ++o < A;) n[o] = g[o];
					return n;
				}
				function fr(g, n, o, A) {
					var I = !o;
					o || (o = {});
					for (var P = -1, y = n.length; ++P < y;) {
						var _ = n[P], S = A ? A(o[_], g[_], _, o, g) : t;
						S === t && (S = g[_]), I ? ur(o, _, S) : hp(o, _, S);
					}
					return o;
				}
				function Io(g, n) {
					return fr(g, yi(g), n);
				}
				function Lo(g, n) {
					return fr(g, wt(g), n);
				}
				function ts(g, n) {
					return function(o, A) {
						var I = re(o) ? y$ : Wa, P = n ? n() : {};
						return I(o, g, Z(A, 2), P);
					};
				}
				function tp(g) {
					return ge(function(n, o) {
						var A = -1, I = o.length, P = I > 1 ? o[I - 1] : t, y = I > 2 ? o[2] : t;
						for (P = g.length > 3 && typeof P == "function" ? (I--, P) : t, y && Me(o[0], o[1], y) && (P = I < 3 ? t : P, I = 1), n = Ae(n); ++A < I;) {
							var _ = o[A];
							_ && g(n, _, A, P);
						}
						return n;
					});
				}
				function Pt(g, n) {
					return function(o, A) {
						if (o == null) return o;
						if (!He(o)) return g(o, A);
						for (var I = o.length, P = n ? I : -1, y = Ae(o); (n ? P-- : ++P < I) && A(y[P], P, y) !== !1;);
						return o;
					};
				}
				function ht(g) {
					return function(n, o, A) {
						for (var I = -1, P = Ae(n), y = A(n), _ = y.length; _--;) {
							var S = y[g ? _ : ++I];
							if (o(P[S], S, P) === !1) break;
						}
						return n;
					};
				}
				function Do(g, n, o) {
					var A = n & q, I = _p(g);
					function P() {
						return (this && this !== Te && this instanceof P ? I : g).apply(A ? o : this, arguments);
					}
					return P;
				}
				function dt(g) {
					return function(n) {
						n = fe(n);
						var o = ep(n) ? tr(n) : t, A = o ? o[0] : n.charAt(0), I = o ? Mr(o, 1).join("") : n.slice(1);
						return A[g]() + I;
					};
				}
				function np(g) {
					return function(n) {
						return qs(dn(hn(n).replace(c$, "")), g, "");
					};
				}
				function _p(g) {
					return function() {
						var n = arguments;
						switch (n.length) {
							case 0: return new g();
							case 1: return new g(n[0]);
							case 2: return new g(n[0], n[1]);
							case 3: return new g(n[0], n[1], n[2]);
							case 4: return new g(n[0], n[1], n[2], n[3]);
							case 5: return new g(n[0], n[1], n[2], n[3], n[4]);
							case 6: return new g(n[0], n[1], n[2], n[3], n[4], n[5]);
							case 7: return new g(n[0], n[1], n[2], n[3], n[4], n[5], n[6]);
						}
						var o = gp(g.prototype), A = g.apply(o, n);
						return Pe(A) ? A : o;
					};
				}
				function Po(g, n, o) {
					var A = _p(g);
					function I() {
						for (var P = arguments.length, y = C(P), _ = P, S = $p(I); _--;) y[_] = arguments[_];
						var N = P < 3 && y[0] !== S && y[P - 1] !== S ? [] : br(y, S);
						return P -= N.length, P < o ? Tt(g, n, ns, I.placeholder, t, y, N, t, t, o - P) : qe(this && this !== Te && this instanceof I ? A : g, this, y);
					}
					return I;
				}
				function vt(g) {
					return function(n, o, A) {
						var I = Ae(n);
						if (!He(n)) {
							var P = Z(o, 3);
							n = xe(n), o = function(_) {
								return P(I[_], _, I);
							};
						}
						var y = g(n, o, A);
						return y > -1 ? I[P ? n[y] : y] : t;
					};
				}
				function yt(g) {
					return dr(function(n) {
						var o = n.length, A = o, I = Ye.prototype.thru;
						for (g && n.reverse(); A--;) {
							var P = n[A];
							if (typeof P != "function") throw new Ze(u);
							if (I && !y && cs(P) == "wrapper") var y = new Ye([], !0);
						}
						for (A = y ? A : o; ++A < o;) {
							P = n[A];
							var _ = cs(P), S = _ == "wrapper" ? di(P) : t;
							S && _i(S[0]) && S[1] == 424 && !S[4].length && S[9] == 1 ? y = y[cs(S[0])].apply(y, S[3]) : y = P.length == 1 && _i(P) ? y[_]() : y.thru(P);
						}
						return function() {
							var N = arguments, O = N[0];
							if (y && N.length == 1 && re(O)) return y.plant(O).value();
							for (var B = 0, W = o ? n[B].apply(this, N) : O; ++B < o;) W = n[B].call(this, W);
							return W;
						};
					});
				}
				function ns(g, n, o, A, I, P, y, _, S, N) {
					var O = n & Oe, B = n & q, W = n & Y, Q = n & 24, k = n & _e, ee = W ? t : _p(g);
					function K() {
						for (var Ee = arguments.length, ae = C(Ee), Ue = Ee; Ue--;) ae[Ue] = arguments[Ue];
						if (Q) var Fr = $p(K), Br = R$(ae, Fr);
						if (A && (ae = Lt(ae, A, I, Q)), P && (ae = Dt(ae, P, y, Q)), Ee -= Br, Q && Ee < N) {
							var ve = br(ae, Fr);
							return Tt(g, n, ns, K.placeholder, o, ae, ve, _, S, N - Ee);
						}
						var or = B ? o : this, _r = W ? or[g] : g;
						return Ee = ae.length, _ ? ae = zo(ae, _) : k && Ee > 1 && ae.reverse(), O && S < Ee && (ae.length = S), this && this !== Te && this instanceof K && (_r = ee || _p(_r)), _r.apply(or, ae);
					}
					return K;
				}
				function mt(g, n) {
					return function(o, A) {
						return Ja(o, g, n(A), {});
					};
				}
				function $s(g, n) {
					return function(o, A) {
						var I;
						if (o === t && A === t) return n;
						if (o !== t && (I = o), A !== t) {
							if (I === t) return A;
							typeof o == "string" || typeof A == "string" ? (o = Ve(o), A = Ve(A)) : (o = ct(o), A = ct(A)), I = g(o, A);
						}
						return I;
					};
				}
				function Li(g) {
					return dr(function(n) {
						return n = De(n, Qe(Z())), ge(function(o) {
							var A = this;
							return g(n, function(I) {
								return qe(I, A, o);
							});
						});
					});
				}
				function as(g, n) {
					n = n === t ? " " : Ve(n);
					var o = n.length;
					if (o < 2) return o ? ui(n, g) : n;
					var A = ui(n, Jp(g / rp(n)));
					return ep(n) ? Mr(tr(A), 0, g).join("") : A.slice(0, g);
				}
				function ho(g, n, o, A) {
					var I = n & q, P = _p(g);
					function y() {
						for (var _ = -1, S = arguments.length, N = -1, O = A.length, B = C(O + S), W = this && this !== Te && this instanceof y ? P : g; ++N < O;) B[N] = A[N];
						for (; S--;) B[N++] = arguments[++_];
						return qe(W, I ? o : this, B);
					}
					return y;
				}
				function _t(g) {
					return function(n, o, A) {
						return A && typeof A != "number" && Me(n, o, A) && (o = A = t), n = mr(n), o === t ? (o = n, n = 0) : o = mr(o), A = A === t ? n < o ? 1 : -1 : mr(A), no(n, o, A, g);
					};
				}
				function os(g) {
					return function(n, o) {
						return typeof n == "string" && typeof o == "string" || (n = pr(n), o = pr(o)), g(n, o);
					};
				}
				function Tt(g, n, o, A, I, P, y, _, S, N) {
					var O = n & oe, B = O ? y : t, W = O ? t : y, Q = O ? P : t, k = O ? t : P;
					n |= O ? Fe : Ce, n &= ~(O ? Ce : Fe), n & J || (n &= -4);
					var ee = [
						g,
						n,
						I,
						Q,
						B,
						k,
						W,
						_,
						S,
						N
					], K = o.apply(t, ee);
					return _i(g) && Ht(K, ee), K.placeholder = A, Wt(K, g, n);
				}
				function Di(g) {
					var n = ye[g];
					return function(o, A) {
						if (o = pr(o), A = A == null ? 0 : we(ie(A), 292), A && Hg(o)) {
							var I = (fe(o) + "e").split("e");
							return I = (fe(n(I[0] + "e" + (+I[1] + A))) + "e").split("e"), +(I[0] + "e" + (+I[1] - A));
						}
						return n(o);
					};
				}
				var vo = sp && 1 / Bp(new sp([, -0]))[1] == Er ? function(g) {
					return new sp(g);
				} : qi;
				function xt(g) {
					return function(n) {
						var o = Re(n);
						return o == ir ? Xs(n) : o == gr ? W$(n) : w$(n, g(n));
					};
				}
				function hr(g, n, o, A, I, P, y, _) {
					var S = n & Y;
					if (!S && typeof g != "function") throw new Ze(u);
					var N = A ? A.length : 0;
					if (N || (n &= -97, A = I = t), y = y === t ? y : me(ie(y), 0), _ = _ === t ? _ : ie(_), N -= I ? I.length : 0, n & Ce) {
						var O = A, B = I;
						A = I = t;
					}
					var W = S ? t : di(g), Q = [
						g,
						n,
						o,
						A,
						I,
						O,
						B,
						P,
						y,
						_
					];
					if (W && Bo(Q, W), g = Q[0], n = Q[1], o = Q[2], A = Q[3], I = Q[4], _ = Q[9] = Q[9] === t ? S ? 0 : g.length : me(Q[9] - N, 0), !_ && n & 24 && (n &= -25), !n || n == q) var k = Do(g, n, o);
					else n == oe || n == ne ? k = Po(g, n, _) : (n == Fe || n == 33) && !I.length ? k = ho(g, n, o, A) : k = ns.apply(t, Q);
					return Wt((W ? at : Ht)(k, Q), g, n);
				}
				function St(g, n, o, A) {
					return g === t || ar(g, pp[o]) && !le.call(A, o) ? n : g;
				}
				function bt(g, n, o, A, I, P) {
					return Pe(g) && Pe(n) && (P.set(n, g), ss(g, n, t, bt, P), P.delete(n)), g;
				}
				function yo(g) {
					return Sp(g) ? t : g;
				}
				function Ct(g, n, o, A, I, P) {
					var y = o & U, _ = g.length, S = n.length;
					if (_ != S && !(y && S > _)) return !1;
					var N = P.get(g), O = P.get(n);
					if (N && O) return N == n && O == g;
					var B = -1, W = !0, Q = o & G ? new Gr() : t;
					for (P.set(g, n), P.set(n, g); ++B < _;) {
						var k = g[B], ee = n[B];
						if (A) var K = y ? A(ee, k, B, n, g, P) : A(k, ee, B, g, n, P);
						if (K !== t) {
							if (K) continue;
							W = !1;
							break;
						}
						if (Q) {
							if (!Gs(n, function(Ee, ae) {
								if (!Ap(Q, ae) && (k === Ee || I(k, Ee, o, A, P))) return Q.push(ae);
							})) {
								W = !1;
								break;
							}
						} else if (!(k === ee || I(k, ee, o, A, P))) {
							W = !1;
							break;
						}
					}
					return P.delete(g), P.delete(n), W;
				}
				function mo(g, n, o, A, I, P, y) {
					switch (o) {
						case Zr:
							if (g.byteLength != n.byteLength || g.byteOffset != n.byteOffset) return !1;
							g = g.buffer, n = n.buffer;
						case Fp: return !(g.byteLength != n.byteLength || !P(new Qp(g), new Qp(n)));
						case te:
						case ce:
						case cp: return ar(+g, +n);
						case cr: return g.name == n.name && g.message == n.message;
						case up:
						case lp: return g == n + "";
						case ir: var _ = Xs;
						case gr:
							var S = A & U;
							if (_ || (_ = Bp), g.size != n.size && !S) return !1;
							var N = y.get(g);
							if (N) return N == n;
							A |= G, y.set(g, n);
							var O = Ct(_(g), _(n), A, I, P, y);
							return y.delete(g), O;
						case wp: if (Pp) return Pp.call(g) == Pp.call(n);
					}
					return !1;
				}
				function _o(g, n, o, A, I, P) {
					var y = o & U, _ = Pi(g), S = _.length;
					if (S != Pi(n).length && !y) return !1;
					for (var N = S; N--;) {
						var O = _[N];
						if (!(y ? O in n : le.call(n, O))) return !1;
					}
					var B = P.get(g), W = P.get(n);
					if (B && W) return B == n && W == g;
					var Q = !0;
					P.set(g, n), P.set(n, g);
					for (var k = y; ++N < S;) {
						O = _[N];
						var ee = g[O], K = n[O];
						if (A) var Ee = y ? A(K, ee, O, n, g, P) : A(ee, K, O, g, n, P);
						if (!(Ee === t ? ee === K || I(ee, K, o, A, P) : Ee)) {
							Q = !1;
							break;
						}
						k || (k = O == "constructor");
					}
					if (Q && !k) {
						var ae = g.constructor, Ue = n.constructor;
						ae != Ue && "constructor" in g && "constructor" in n && !(typeof ae == "function" && ae instanceof ae && typeof Ue == "function" && Ue instanceof Ue) && (Q = !1);
					}
					return P.delete(g), P.delete(n), Q;
				}
				function dr(g) {
					return xi(Ut(g, t, kt), g + "");
				}
				function Pi(g) {
					return Zg(g, xe, yi);
				}
				function hi(g) {
					return Zg(g, We, wt);
				}
				var di = Zp ? function(g) {
					return Zp.get(g);
				} : qi;
				function cs(g) {
					for (var n = g.name + "", o = ip[n], A = le.call(ip, n) ? o.length : 0; A--;) {
						var I = o[A], P = I.func;
						if (P == null || P == g) return I.name;
					}
					return n;
				}
				function $p(g) {
					return (le.call(D, "placeholder") ? D : g).placeholder;
				}
				function Z() {
					var g = D.iteratee || Wi;
					return g = g === Wi ? et : g, arguments.length ? g(arguments[0], arguments[1]) : g;
				}
				function us(g, n) {
					var o = g.__data__;
					return Oo(n) ? o[typeof n == "string" ? "string" : "hash"] : o.map;
				}
				function vi(g) {
					for (var n = xe(g), o = n.length; o--;) {
						var A = n[o], I = g[A];
						n[o] = [
							A,
							I,
							Nt(I)
						];
					}
					return n;
				}
				function kr(g, n) {
					var o = U$(g, n);
					return jg(o) ? o : t;
				}
				function To(g) {
					var n = le.call(g, zr), o = g[zr];
					try {
						g[zr] = t;
						var A = !0;
					} catch {}
					var I = qp.call(g);
					return A && (n ? g[zr] = o : delete g[zr]), I;
				}
				var yi = Ys ? function(g) {
					return g == null ? [] : (g = Ae(g), xr(Ys(g), function(n) {
						return Ug.call(g, n);
					}));
				} : Gi, wt = Ys ? function(g) {
					for (var n = []; g;) Sr(n, yi(g)), g = Vp(g);
					return n;
				} : Gi, Re = Ne;
				(js && Re(new js(/* @__PURE__ */ new ArrayBuffer(1))) != Zr || Ip && Re(new Ip()) != ir || ei && Re(ei.resolve()) != ki || sp && Re(new sp()) != gr || Lp && Re(new Lp()) != fp) && (Re = function(g) {
					var n = Ne(g), o = n == Lr ? g.constructor : t, A = o ? Kr(o) : "";
					if (A) switch (A) {
						case aa: return Zr;
						case oa: return ir;
						case ca: return ki;
						case ua: return gr;
						case la: return fp;
					}
					return n;
				});
				function xo(g, n, o) {
					for (var A = -1, I = o.length; ++A < I;) {
						var P = o[A], y = P.size;
						switch (P.type) {
							case "drop":
								g += y;
								break;
							case "dropRight":
								n -= y;
								break;
							case "take":
								n = we(n, g + y);
								break;
							case "takeRight": g = me(g, n - y);
						}
					}
					return {
						start: g,
						end: n
					};
				}
				function So(g) {
					var n = g.match(Gn);
					return n ? n[1].split(Qn) : [];
				}
				function Rt(g, n, o) {
					n = Nr(n, g);
					for (var A = -1, I = n.length, P = !1; ++A < I;) {
						var y = $r(n[A]);
						if (!(P = g != null && o(g, y))) break;
						g = g[y];
					}
					return P || ++A != I ? P : (I = g == null ? 0 : g.length, !!I && Ls(I) && vr(y, I) && (re(g) || Jr(g)));
				}
				function bo(g) {
					var n = g.length, o = new g.constructor(n);
					return n && typeof g[0] == "string" && le.call(g, "index") && (o.index = g.index, o.input = g.input), o;
				}
				function Ot(g) {
					return typeof g.constructor == "function" && !Tp(g) ? gp(Vp(g)) : {};
				}
				function Co(g, n, o) {
					var A = g.constructor;
					switch (n) {
						case Fp: return Ii(g);
						case te:
						case ce: return new A(+g);
						case Zr: return fo(g, o);
						case vs:
						case ys:
						case ms:
						case _s:
						case Ts:
						case xs:
						case Ss:
						case bs:
						case Cs: return Et(g, o);
						case ir: return new A();
						case cp:
						case lp: return new A(g);
						case up: return Fo(g);
						case gr: return new A();
						case wp: return Ao(g);
					}
				}
				function wo(g, n) {
					var o = n.length;
					if (!o) return g;
					var A = o - 1;
					return n[A] = (o > 1 ? "& " : "") + n[A], n = n.join(o > 2 ? ", " : " "), g.replace(qn, `{
/* [wrapped with ` + n + `] */
`);
				}
				function Ro(g) {
					return re(g) || Jr(g) || !!(Bg && g && g[Bg]);
				}
				function vr(g, n) {
					var o = typeof g;
					return n = n ?? sr, !!n && (o == "number" || o != "symbol" && jn.test(g)) && g > -1 && g % 1 == 0 && g < n;
				}
				function Me(g, n, o) {
					if (!Pe(o)) return !1;
					var A = typeof n;
					return (A == "number" ? He(o) && vr(n, o.length) : A == "string" && n in o) ? ar(o[n], g) : !1;
				}
				function mi(g, n) {
					if (re(g)) return !1;
					var o = typeof g;
					return o == "number" || o == "symbol" || o == "boolean" || g == null || ke(g) ? !0 : Bn.test(g) || !Un.test(g) || n != null && g in Ae(n);
				}
				function Oo(g) {
					var n = typeof g;
					return n == "string" || n == "number" || n == "symbol" || n == "boolean" ? g !== "__proto__" : g === null;
				}
				function _i(g) {
					var n = cs(g), o = D[n];
					if (typeof o != "function" || !(n in $e.prototype)) return !1;
					if (g === o) return !0;
					var A = di(o);
					return !!A && g === A[0];
				}
				function No(g) {
					return !!Og && Og in g;
				}
				var Mo = Wp ? yr : Qi;
				function Tp(g) {
					var n = g && g.constructor;
					return g === (typeof n == "function" && n.prototype || pp);
				}
				function Nt(g) {
					return g === g && !Pe(g);
				}
				function Mt(g, n) {
					return function(o) {
						return o == null ? !1 : o[g] === n && (n !== t || g in Ae(o));
					};
				}
				function Uo(g) {
					var n = Es(g, function(A) {
						return o.size === h && o.clear(), A;
					}), o = n.cache;
					return n;
				}
				function Bo(g, n) {
					var o = g[1], A = n[1], I = o | A, P = I < 131, y = A == Oe && o == oe || A == Oe && o == Se && g[7].length <= n[8] || A == 384 && n[7].length <= n[8] && o == oe;
					if (!(P || y)) return g;
					A & q && (g[2] = n[2], I |= o & q ? 0 : J);
					var _ = n[3];
					if (_) {
						var S = g[3];
						g[3] = S ? Lt(S, _, n[4]) : _, g[4] = S ? br(g[3], v) : n[4];
					}
					return _ = n[5], _ && (S = g[5], g[5] = S ? Dt(S, _, n[6]) : _, g[6] = S ? br(g[5], v) : n[6]), _ = n[7], _ && (g[7] = _), A & Oe && (g[8] = g[8] == null ? n[8] : we(g[8], n[8])), g[9] == null && (g[9] = n[9]), g[0] = n[0], g[1] = I, g;
				}
				function Ho(g) {
					var n = [];
					if (g != null) for (var o in Ae(g)) n.push(o);
					return n;
				}
				function Wo(g) {
					return qp.call(g);
				}
				function Ut(g, n, o) {
					return n = me(n === t ? g.length - 1 : n, 0), function() {
						for (var A = arguments, I = -1, P = me(A.length - n, 0), y = C(P); ++I < P;) y[I] = A[n + I];
						I = -1;
						for (var _ = C(n + 1); ++I < n;) _[I] = A[I];
						return _[n] = o(y), qe(g, this, _);
					};
				}
				function Bt(g, n) {
					return n.length < 2 ? g : Vr(g, er(n, 0, -1));
				}
				function zo(g, n) {
					for (var o = g.length, A = we(n.length, o), I = Be(g); A--;) {
						var P = n[A];
						g[A] = vr(P, o) ? I[P] : t;
					}
					return g;
				}
				function Ti(g, n) {
					if (!(n === "constructor" && typeof g[n] == "function") && n != "__proto__") return g[n];
				}
				var Ht = zt(at), xp = pa || function(g, n) {
					return Te.setTimeout(g, n);
				}, xi = zt(oo);
				function Wt(g, n, o) {
					var A = n + "";
					return xi(g, wo(A, qo(So(A), o)));
				}
				function zt(g) {
					var n = 0, o = 0;
					return function() {
						var A = ta(), I = Ps - (A - o);
						if (o = A, I > 0) {
							if (++n >= Ke) return arguments[0];
						} else n = 0;
						return g.apply(t, arguments);
					};
				}
				function ls(g, n) {
					var o = -1, A = g.length, I = A - 1;
					for (n = n === t ? A : n; ++o < n;) {
						var P = ci(o, I), y = g[P];
						g[P] = g[o], g[o] = y;
					}
					return g.length = n, g;
				}
				var qt = Uo(function(g) {
					var n = [];
					return g.charCodeAt(0) === 46 && n.push(""), g.replace(Hn, function(o, A, I, P) {
						n.push(I ? P.replace(kn, "$1") : A || o);
					}), n;
				});
				function $r(g) {
					if (typeof g == "string" || ke(g)) return g;
					var n = g + "";
					return n == "0" && 1 / g == -1e400 ? "-0" : n;
				}
				function Kr(g) {
					if (g != null) {
						try {
							return zp.call(g);
						} catch {}
						try {
							return g + "";
						} catch {}
					}
					return "";
				}
				function qo(g, n) {
					return Ge(H, function(o) {
						var A = "_." + o[0];
						n & o[1] && !Mp(g, A) && g.push(A);
					}), g.sort();
				}
				function Gt(g) {
					if (g instanceof $e) return g.clone();
					var n = new Ye(g.__wrapped__, g.__chain__);
					return n.__actions__ = Be(g.__actions__), n.__index__ = g.__index__, n.__values__ = g.__values__, n;
				}
				function Go(g, n, o) {
					(o ? Me(g, n, o) : n === t) ? n = 1 : n = me(ie(n), 0);
					var A = g == null ? 0 : g.length;
					if (!A || n < 1) return [];
					for (var I = 0, P = 0, y = C(Jp(A / n)); I < A;) y[P++] = er(g, I, I += n);
					return y;
				}
				function Qo(g) {
					for (var n = -1, o = g == null ? 0 : g.length, A = 0, I = []; ++n < o;) {
						var P = g[n];
						P && (I[A++] = P);
					}
					return I;
				}
				function Vo() {
					var g = arguments.length;
					if (!g) return [];
					for (var n = C(g - 1), o = arguments[0], A = g; A--;) n[A - 1] = arguments[A];
					return Sr(re(o) ? Be(o) : [o], be(n, 1));
				}
				var ko = ge(function(g, n) {
					return de(g) ? dp(g, be(n, 1, de, !0)) : [];
				}), Ko = ge(function(g, n) {
					var o = rr(n);
					return de(o) && (o = t), de(g) ? dp(g, be(n, 1, de, !0), Z(o, 2)) : [];
				}), Jo = ge(function(g, n) {
					var o = rr(n);
					return de(o) && (o = t), de(g) ? dp(g, be(n, 1, de, !0), t, o) : [];
				});
				function Xo(g, n, o) {
					var A = g == null ? 0 : g.length;
					return A ? (n = o || n === t ? 1 : ie(n), er(g, n < 0 ? 0 : n, A)) : [];
				}
				function Zo(g, n, o) {
					var A = g == null ? 0 : g.length;
					return A ? (n = o || n === t ? 1 : ie(n), n = A - n, er(g, 0, n < 0 ? 0 : n)) : [];
				}
				function Yo(g, n) {
					return g && g.length ? gs(g, Z(n, 3), !0, !0) : [];
				}
				function jo(g, n) {
					return g && g.length ? gs(g, Z(n, 3), !0) : [];
				}
				function ec(g, n, o, A) {
					var I = g == null ? 0 : g.length;
					return I ? (o && typeof o != "number" && Me(g, n, o) && (o = 0, A = I), Qa(g, n, o, A)) : [];
				}
				function Qt(g, n, o) {
					var A = g == null ? 0 : g.length;
					if (!A) return -1;
					var I = o == null ? 0 : ie(o);
					return I < 0 && (I = me(A + I, 0)), Up(g, Z(n, 3), I);
				}
				function Vt(g, n, o) {
					var A = g == null ? 0 : g.length;
					if (!A) return -1;
					var I = A - 1;
					return o !== t && (I = ie(o), I = o < 0 ? me(A + I, 0) : we(I, A - 1)), Up(g, Z(n, 3), I, !0);
				}
				function kt(g) {
					return g != null && g.length ? be(g, 1) : [];
				}
				function rc(g) {
					return g != null && g.length ? be(g, Er) : [];
				}
				function pc(g, n) {
					return g != null && g.length ? (n = n === t ? 1 : ie(n), be(g, n)) : [];
				}
				function sc(g) {
					for (var n = -1, o = g == null ? 0 : g.length, A = {}; ++n < o;) {
						var I = g[n];
						ur(A, I[0], I[1]);
					}
					return A;
				}
				function Kt(g) {
					return g && g.length ? g[0] : t;
				}
				function ic(g, n, o) {
					var A = g == null ? 0 : g.length;
					if (!A) return -1;
					var I = o == null ? 0 : ie(o);
					return I < 0 && (I = me(A + I, 0)), jr(g, n, I);
				}
				function gc(g) {
					return g != null && g.length ? er(g, 0, -1) : [];
				}
				var tc = ge(function(g) {
					var n = De(g, Ai);
					return n.length && n[0] === g[0] ? ti(n) : [];
				}), nc = ge(function(g) {
					var n = rr(g), o = De(g, Ai);
					return n === rr(o) ? n = t : o.pop(), o.length && o[0] === g[0] ? ti(o, Z(n, 2)) : [];
				}), $c = ge(function(g) {
					var n = rr(g), o = De(g, Ai);
					return n = typeof n == "function" ? n : t, n && o.pop(), o.length && o[0] === g[0] ? ti(o, t, n) : [];
				});
				function ac(g, n) {
					return g == null ? "" : ia.call(g, n);
				}
				function rr(g) {
					var n = g == null ? 0 : g.length;
					return n ? g[n - 1] : t;
				}
				function oc(g, n, o) {
					var A = g == null ? 0 : g.length;
					if (!A) return -1;
					var I = A;
					return o !== t && (I = ie(o), I = I < 0 ? me(A + I, 0) : we(I, A - 1)), n === n ? q$(g, n, I) : Up(g, _g, I, !0);
				}
				function cc(g, n) {
					return g && g.length ? gt(g, ie(n)) : t;
				}
				var uc = ge(Jt);
				function Jt(g, n) {
					return g && g.length && n && n.length ? oi(g, n) : g;
				}
				function lc(g, n, o) {
					return g && g.length && n && n.length ? oi(g, n, Z(o, 2)) : g;
				}
				function fc(g, n, o) {
					return g && g.length && n && n.length ? oi(g, n, t, o) : g;
				}
				var Fc = dr(function(g, n) {
					var o = g == null ? 0 : g.length, A = pi(g, n);
					return $t(g, De(n, function(I) {
						return vr(I, o) ? +I : I;
					}).sort(It)), A;
				});
				function Ac(g, n) {
					var o = [];
					if (!(g && g.length)) return o;
					var A = -1, I = [], P = g.length;
					for (n = Z(n, 3); ++A < P;) {
						var y = g[A];
						n(y, A, g) && (o.push(y), I.push(A));
					}
					return $t(g, I), o;
				}
				function Si(g) {
					return g == null ? g : $a.call(g);
				}
				function Ec(g, n, o) {
					var A = g == null ? 0 : g.length;
					return A ? (o && typeof o != "number" && Me(g, n, o) ? (n = 0, o = A) : (n = n == null ? 0 : ie(n), o = o === t ? A : ie(o)), er(g, n, o)) : [];
				}
				function Ic(g, n) {
					return is(g, n);
				}
				function Lc(g, n, o) {
					return li(g, n, Z(o, 2));
				}
				function Dc(g, n) {
					var o = g == null ? 0 : g.length;
					if (o) {
						var A = is(g, n);
						if (A < o && ar(g[A], n)) return A;
					}
					return -1;
				}
				function Pc(g, n) {
					return is(g, n, !0);
				}
				function hc(g, n, o) {
					return li(g, n, Z(o, 2), !0);
				}
				function dc(g, n) {
					if (g != null && g.length) {
						var o = is(g, n, !0) - 1;
						if (ar(g[o], n)) return o;
					}
					return -1;
				}
				function vc(g) {
					return g && g.length ? ot(g) : [];
				}
				function yc(g, n) {
					return g && g.length ? ot(g, Z(n, 2)) : [];
				}
				function mc(g) {
					var n = g == null ? 0 : g.length;
					return n ? er(g, 1, n) : [];
				}
				function _c(g, n, o) {
					return g && g.length ? (n = o || n === t ? 1 : ie(n), er(g, 0, n < 0 ? 0 : n)) : [];
				}
				function Tc(g, n, o) {
					var A = g == null ? 0 : g.length;
					return A ? (n = o || n === t ? 1 : ie(n), n = A - n, er(g, n < 0 ? 0 : n, A)) : [];
				}
				function xc(g, n) {
					return g && g.length ? gs(g, Z(n, 3), !1, !0) : [];
				}
				function Sc(g, n) {
					return g && g.length ? gs(g, Z(n, 3)) : [];
				}
				var bc = ge(function(g) {
					return Or(be(g, 1, de, !0));
				}), Cc = ge(function(g) {
					var n = rr(g);
					return de(n) && (n = t), Or(be(g, 1, de, !0), Z(n, 2));
				}), wc = ge(function(g) {
					var n = rr(g);
					return n = typeof n == "function" ? n : t, Or(be(g, 1, de, !0), t, n);
				});
				function Rc(g) {
					return g && g.length ? Or(g) : [];
				}
				function Oc(g, n) {
					return g && g.length ? Or(g, Z(n, 2)) : [];
				}
				function Nc(g, n) {
					return n = typeof n == "function" ? n : t, g && g.length ? Or(g, t, n) : [];
				}
				function bi(g) {
					if (!(g && g.length)) return [];
					var n = 0;
					return g = xr(g, function(o) {
						if (de(o)) return n = me(o.length, n), !0;
					}), Ks(n, function(o) {
						return De(g, Qs(o));
					});
				}
				function Xt(g, n) {
					if (!(g && g.length)) return [];
					var o = bi(g);
					return n == null ? o : De(o, function(A) {
						return qe(n, t, A);
					});
				}
				var Mc = ge(function(g, n) {
					return de(g) ? dp(g, n) : [];
				}), Uc = ge(function(g) {
					return Fi(xr(g, de));
				}), Bc = ge(function(g) {
					var n = rr(g);
					return de(n) && (n = t), Fi(xr(g, de), Z(n, 2));
				}), Hc = ge(function(g) {
					var n = rr(g);
					return n = typeof n == "function" ? n : t, Fi(xr(g, de), t, n);
				}), Wc = ge(bi);
				function zc(g, n) {
					return ft(g || [], n || [], hp);
				}
				function qc(g, n) {
					return ft(g || [], n || [], mp);
				}
				var Gc = ge(function(g) {
					var n = g.length, o = n > 1 ? g[n - 1] : t;
					return o = typeof o == "function" ? (g.pop(), o) : t, Xt(g, o);
				});
				function Zt(g) {
					var n = D(g);
					return n.__chain__ = !0, n;
				}
				function Qc(g, n) {
					return n(g), g;
				}
				function fs(g, n) {
					return n(g);
				}
				var Vc = dr(function(g) {
					var n = g.length, o = n ? g[0] : 0, A = this.__wrapped__, I = function(P) {
						return pi(P, g);
					};
					return n > 1 || this.__actions__.length || !(A instanceof $e) || !vr(o) ? this.thru(I) : (A = A.slice(o, +o + (n ? 1 : 0)), A.__actions__.push({
						func: fs,
						args: [I],
						thisArg: t
					}), new Ye(A, this.__chain__).thru(function(P) {
						return n && !P.length && P.push(t), P;
					}));
				});
				function kc() {
					return Zt(this);
				}
				function Kc() {
					return new Ye(this.value(), this.__chain__);
				}
				function Jc() {
					this.__values__ === t && (this.__values__ = un(this.value()));
					var g = this.__index__ >= this.__values__.length;
					return {
						done: g,
						value: g ? t : this.__values__[this.__index__++]
					};
				}
				function Xc() {
					return this;
				}
				function Zc(g) {
					for (var n, o = this; o instanceof jp;) {
						var A = Gt(o);
						A.__index__ = 0, A.__values__ = t, n ? I.__wrapped__ = A : n = A;
						var I = A;
						o = o.__wrapped__;
					}
					return I.__wrapped__ = g, n;
				}
				function Yc() {
					var g = this.__wrapped__;
					if (g instanceof $e) {
						var n = g;
						return this.__actions__.length && (n = new $e(this)), n = n.reverse(), n.__actions__.push({
							func: fs,
							args: [Si],
							thisArg: t
						}), new Ye(n, this.__chain__);
					}
					return this.thru(Si);
				}
				function jc() {
					return lt(this.__wrapped__, this.__actions__);
				}
				var eu = ts(function(g, n, o) {
					le.call(g, o) ? ++g[o] : ur(g, o, 1);
				});
				function ru(g, n, o) {
					var A = re(g) ? yg : Ga;
					return o && Me(g, n, o) && (n = t), A(g, Z(n, 3));
				}
				function pu(g, n) {
					return (re(g) ? xr : Jg)(g, Z(n, 3));
				}
				var su = vt(Qt), iu = vt(Vt);
				function gu(g, n) {
					return be(Fs(g, n), 1);
				}
				function tu(g, n) {
					return be(Fs(g, n), Er);
				}
				function nu(g, n, o) {
					return o = o === t ? 1 : ie(o), be(Fs(g, n), o);
				}
				function Yt(g, n) {
					return (re(g) ? Ge : Rr)(g, Z(n, 3));
				}
				function jt(g, n) {
					return (re(g) ? m$ : Kg)(g, Z(n, 3));
				}
				var $u = ts(function(g, n, o) {
					le.call(g, o) ? g[o].push(n) : ur(g, o, [n]);
				});
				function au(g, n, o, A) {
					g = He(g) ? g : op(g), o = o && !A ? ie(o) : 0;
					var I = g.length;
					return o < 0 && (o = me(I + o, 0)), Ds(g) ? o <= I && g.indexOf(n, o) > -1 : !!I && jr(g, n, o) > -1;
				}
				var ou = ge(function(g, n, o) {
					var A = -1, I = typeof n == "function", P = He(g) ? C(g.length) : [];
					return Rr(g, function(y) {
						P[++A] = I ? qe(n, y, o) : vp(y, n, o);
					}), P;
				}), cu = ts(function(g, n, o) {
					ur(g, o, n);
				});
				function Fs(g, n) {
					return (re(g) ? De : pt)(g, Z(n, 3));
				}
				function uu(g, n, o, A) {
					return g == null ? [] : (re(n) || (n = n == null ? [] : [n]), o = A ? t : o, re(o) || (o = o == null ? [] : [o]), tt(g, n, o));
				}
				var lu = ts(function(g, n, o) {
					g[o ? 0 : 1].push(n);
				}, function() {
					return [[], []];
				});
				function fu(g, n, o) {
					var A = re(g) ? qs : xg, I = arguments.length < 3;
					return A(g, Z(n, 4), o, I, Rr);
				}
				function Fu(g, n, o) {
					var A = re(g) ? _$ : xg, I = arguments.length < 3;
					return A(g, Z(n, 4), o, I, Kg);
				}
				function Au(g, n) {
					return (re(g) ? xr : Jg)(g, Is(Z(n, 3)));
				}
				function Eu(g) {
					return (re(g) ? Gg : $o)(g);
				}
				function Iu(g, n, o) {
					return (o ? Me(g, n, o) : n === t) ? n = 1 : n = ie(n), (re(g) ? Ba : ao)(g, n);
				}
				function Lu(g) {
					return (re(g) ? Ha : co)(g);
				}
				function Du(g) {
					if (g == null) return 0;
					if (He(g)) return Ds(g) ? rp(g) : g.length;
					var n = Re(g);
					return n == ir || n == gr ? g.size : $i(g).length;
				}
				function Pu(g, n, o) {
					var A = re(g) ? Gs : uo;
					return o && Me(g, n, o) && (n = t), A(g, Z(n, 3));
				}
				var hu = ge(function(g, n) {
					if (g == null) return [];
					var o = n.length;
					return o > 1 && Me(g, n[0], n[1]) ? n = [] : o > 2 && Me(n[0], n[1], n[2]) && (n = [n[0]]), tt(g, be(n, 1), []);
				}), As = ra || function() {
					return Te.Date.now();
				};
				function du(g, n) {
					if (typeof n != "function") throw new Ze(u);
					return g = ie(g), function() {
						if (--g < 1) return n.apply(this, arguments);
					};
				}
				function en(g, n, o) {
					return n = o ? t : n, n = g && n == null ? g.length : n, hr(g, Oe, t, t, t, t, n);
				}
				function rn(g, n) {
					var o;
					if (typeof n != "function") throw new Ze(u);
					return g = ie(g), function() {
						return --g > 0 && (o = n.apply(this, arguments)), g <= 1 && (n = t), o;
					};
				}
				var Ci = ge(function(g, n, o) {
					var A = q;
					if (o.length) {
						var I = br(o, $p(Ci));
						A |= Fe;
					}
					return hr(g, A, n, o, I);
				}), pn = ge(function(g, n, o) {
					var A = 3;
					if (o.length) {
						var I = br(o, $p(pn));
						A |= Fe;
					}
					return hr(n, A, g, o, I);
				});
				function sn(g, n, o) {
					n = o ? t : n;
					var A = hr(g, oe, t, t, t, t, t, n);
					return A.placeholder = sn.placeholder, A;
				}
				function gn(g, n, o) {
					n = o ? t : n;
					var A = hr(g, ne, t, t, t, t, t, n);
					return A.placeholder = gn.placeholder, A;
				}
				function tn(g, n, o) {
					var A, I, P, y, _, S, N = 0, O = !1, B = !1, W = !0;
					if (typeof g != "function") throw new Ze(u);
					n = pr(n) || 0, Pe(o) && (O = !!o.leading, B = "maxWait" in o, P = B ? me(pr(o.maxWait) || 0, n) : P, W = "trailing" in o ? !!o.trailing : W);
					function Q(ve) {
						var or = A, _r = I;
						return A = I = t, N = ve, y = g.apply(_r, or), y;
					}
					function k(ve) {
						return N = ve, _ = xp(Ee, n), O ? Q(ve) : y;
					}
					function ee(ve) {
						var or = ve - S, _r = ve - N, mn = n - or;
						return B ? we(mn, P - _r) : mn;
					}
					function K(ve) {
						var or = ve - S, _r = ve - N;
						return S === t || or >= n || or < 0 || B && _r >= P;
					}
					function Ee() {
						var ve = As();
						if (K(ve)) return ae(ve);
						_ = xp(Ee, ee(ve));
					}
					function ae(ve) {
						return _ = t, W && A ? Q(ve) : (A = I = t, y);
					}
					function Ue() {
						_ !== t && Ft(_), N = 0, A = S = I = _ = t;
					}
					function Fr() {
						return _ === t ? y : ae(As());
					}
					function Br() {
						var ve = As(), or = K(ve);
						if (A = arguments, I = this, S = ve, or) {
							if (_ === t) return k(S);
							if (B) return Ft(_), _ = xp(Ee, n), Q(S);
						}
						return _ === t && (_ = xp(Ee, n)), y;
					}
					return Br.cancel = Ue, Br.flush = Fr, Br;
				}
				var vu = ge(function(g, n) {
					return kg(g, 1, n);
				}), yu = ge(function(g, n, o) {
					return kg(g, pr(n) || 0, o);
				});
				function mu(g) {
					return hr(g, _e);
				}
				function Es(g, n) {
					if (typeof g != "function" || n != null && typeof n != "function") throw new Ze(u);
					var o = function() {
						var A = arguments, I = n ? n.apply(this, A) : A[0], P = o.cache;
						if (P.has(I)) return P.get(I);
						var y = g.apply(this, A);
						return o.cache = P.set(I, y) || P, y;
					};
					return o.cache = new (Es.Cache || Pr)(), o;
				}
				Es.Cache = Pr;
				function Is(g) {
					if (typeof g != "function") throw new Ze(u);
					return function() {
						var n = arguments;
						switch (n.length) {
							case 0: return !g.call(this);
							case 1: return !g.call(this, n[0]);
							case 2: return !g.call(this, n[0], n[1]);
							case 3: return !g.call(this, n[0], n[1], n[2]);
						}
						return !g.apply(this, n);
					};
				}
				function _u(g) {
					return rn(2, g);
				}
				var Tu = lo(function(g, n) {
					n = n.length == 1 && re(n[0]) ? De(n[0], Qe(Z())) : De(be(n, 1), Qe(Z()));
					var o = n.length;
					return ge(function(A) {
						for (var I = -1, P = we(A.length, o); ++I < P;) A[I] = n[I].call(this, A[I]);
						return qe(g, this, A);
					});
				}), wi = ge(function(g, n) {
					return hr(g, Fe, t, n, br(n, $p(wi)));
				}), nn = ge(function(g, n) {
					return hr(g, Ce, t, n, br(n, $p(nn)));
				}), xu = dr(function(g, n) {
					return hr(g, Se, t, t, t, n);
				});
				function Su(g, n) {
					if (typeof g != "function") throw new Ze(u);
					return n = n === t ? n : ie(n), ge(g, n);
				}
				function bu(g, n) {
					if (typeof g != "function") throw new Ze(u);
					return n = n == null ? 0 : me(ie(n), 0), ge(function(o) {
						var A = o[n], I = Mr(o, 0, n);
						return A && Sr(I, A), qe(g, this, I);
					});
				}
				function Cu(g, n, o) {
					var A = !0, I = !0;
					if (typeof g != "function") throw new Ze(u);
					return Pe(o) && (A = "leading" in o ? !!o.leading : A, I = "trailing" in o ? !!o.trailing : I), tn(g, n, {
						leading: A,
						maxWait: n,
						trailing: I
					});
				}
				function wu(g) {
					return en(g, 1);
				}
				function Ru(g, n) {
					return wi(Ei(n), g);
				}
				function Ou() {
					if (!arguments.length) return [];
					var g = arguments[0];
					return re(g) ? g : [g];
				}
				function Nu(g) {
					return je(g, w);
				}
				function Mu(g, n) {
					return n = typeof n == "function" ? n : t, je(g, w, n);
				}
				function Uu(g) {
					return je(g, 5);
				}
				function Bu(g, n) {
					return n = typeof n == "function" ? n : t, je(g, 5, n);
				}
				function Hu(g, n) {
					return n == null || Vg(g, n, xe(n));
				}
				function ar(g, n) {
					return g === n || g !== g && n !== n;
				}
				var Wu = os(gi), zu = os(function(g, n) {
					return g >= n;
				}), Jr = Yg((function() {
					return arguments;
				})()) ? Yg : function(g) {
					return he(g) && le.call(g, "callee") && !Ug.call(g, "callee");
				}, re = C.isArray, qu = Lg ? Qe(Lg) : Xa;
				function He(g) {
					return g != null && Ls(g.length) && !yr(g);
				}
				function de(g) {
					return he(g) && He(g);
				}
				function Gu(g) {
					return g === !0 || g === !1 || he(g) && Ne(g) == te;
				}
				var Ur = sa || Qi, Qu = Dg ? Qe(Dg) : Za;
				function Vu(g) {
					return he(g) && g.nodeType === 1 && !Sp(g);
				}
				function ku(g) {
					if (g == null) return !0;
					if (He(g) && (re(g) || typeof g == "string" || typeof g.splice == "function" || Ur(g) || ap(g) || Jr(g))) return !g.length;
					var n = Re(g);
					if (n == ir || n == gr) return !g.size;
					if (Tp(g)) return !$i(g).length;
					for (var o in g) if (le.call(g, o)) return !1;
					return !0;
				}
				function Ku(g, n) {
					return yp(g, n);
				}
				function Ju(g, n, o) {
					o = typeof o == "function" ? o : t;
					var A = o ? o(g, n) : t;
					return A === t ? yp(g, n, t, o) : !!A;
				}
				function Ri(g) {
					if (!he(g)) return !1;
					var n = Ne(g);
					return n == cr || n == Hr || typeof g.message == "string" && typeof g.name == "string" && !Sp(g);
				}
				function Xu(g) {
					return typeof g == "number" && Hg(g);
				}
				function yr(g) {
					if (!Pe(g)) return !1;
					var n = Ne(g);
					return n == Ir || n == Vi || n == pe || n == Tn;
				}
				function $n(g) {
					return typeof g == "number" && g == ie(g);
				}
				function Ls(g) {
					return typeof g == "number" && g > -1 && g % 1 == 0 && g <= sr;
				}
				function Pe(g) {
					var n = typeof g;
					return g != null && (n == "object" || n == "function");
				}
				function he(g) {
					return g != null && typeof g == "object";
				}
				var an = Pg ? Qe(Pg) : ja;
				function Zu(g, n) {
					return g === n || ni(g, n, vi(n));
				}
				function Yu(g, n, o) {
					return o = typeof o == "function" ? o : t, ni(g, n, vi(n), o);
				}
				function ju(g) {
					return on(g) && g != +g;
				}
				function el(g) {
					if (Mo(g)) throw new j(l);
					return jg(g);
				}
				function rl(g) {
					return g === null;
				}
				function pl(g) {
					return g == null;
				}
				function on(g) {
					return typeof g == "number" || he(g) && Ne(g) == cp;
				}
				function Sp(g) {
					if (!he(g) || Ne(g) != Lr) return !1;
					var n = Vp(g);
					if (n === null) return !0;
					var o = le.call(n, "constructor") && n.constructor;
					return typeof o == "function" && o instanceof o && zp.call(o) == Z$;
				}
				var Oi = hg ? Qe(hg) : eo;
				function sl(g) {
					return $n(g) && g >= -0x1fffffffffffff && g <= sr;
				}
				var cn = dg ? Qe(dg) : ro;
				function Ds(g) {
					return typeof g == "string" || !re(g) && he(g) && Ne(g) == lp;
				}
				function ke(g) {
					return typeof g == "symbol" || he(g) && Ne(g) == wp;
				}
				var ap = vg ? Qe(vg) : po;
				function il(g) {
					return g === t;
				}
				function gl(g) {
					return he(g) && Re(g) == fp;
				}
				function tl(g) {
					return he(g) && Ne(g) == Sn;
				}
				var nl = os(ai), $l = os(function(g, n) {
					return g <= n;
				});
				function un(g) {
					if (!g) return [];
					if (He(g)) return Ds(g) ? tr(g) : Be(g);
					if (Ep && g[Ep]) return H$(g[Ep]());
					var n = Re(g);
					return (n == ir ? Xs : n == gr ? Bp : op)(g);
				}
				function mr(g) {
					return g ? (g = pr(g), g === Er || g === -1e400 ? (g < 0 ? -1 : 1) * Cp : g === g ? g : 0) : g === 0 ? g : 0;
				}
				function ie(g) {
					var n = mr(g), o = n % 1;
					return n === n ? o ? n - o : n : 0;
				}
				function ln(g) {
					return g ? Qr(ie(g), 0, Je) : 0;
				}
				function pr(g) {
					if (typeof g == "number") return g;
					if (ke(g)) return Xr;
					if (Pe(g)) {
						var n = typeof g.valueOf == "function" ? g.valueOf() : g;
						g = Pe(n) ? n + "" : n;
					}
					if (typeof g != "string") return g === 0 ? g : +g;
					g = Sg(g);
					var o = Xn.test(g);
					return o || Yn.test(g) ? d$(g.slice(2), o ? 2 : 8) : Jn.test(g) ? Xr : +g;
				}
				function fn(g) {
					return fr(g, We(g));
				}
				function al(g) {
					return g ? Qr(ie(g), -0x1fffffffffffff, sr) : g === 0 ? g : 0;
				}
				function fe(g) {
					return g == null ? "" : Ve(g);
				}
				var ol = tp(function(g, n) {
					if (Tp(n) || He(n)) {
						fr(n, xe(n), g);
						return;
					}
					for (var o in n) le.call(n, o) && hp(g, o, n[o]);
				}), Fn = tp(function(g, n) {
					fr(n, We(n), g);
				}), An = tp(function(g, n, o, A) {
					fr(n, We(n), g, A);
				}), Ni = tp(function(g, n, o, A) {
					fr(n, xe(n), g, A);
				}), cl = dr(pi);
				function ul(g, n) {
					var o = gp(g);
					return n == null ? o : Qg(o, n);
				}
				var ll = ge(function(g, n) {
					g = Ae(g);
					var o = -1, A = n.length, I = A > 2 ? n[2] : t;
					for (I && Me(n[0], n[1], I) && (A = 1); ++o < A;) for (var P = n[o], y = We(P), _ = -1, S = y.length; ++_ < S;) {
						var N = y[_], O = g[N];
						(O === t || ar(O, pp[N]) && !le.call(g, N)) && (g[N] = P[N]);
					}
					return g;
				}), fl = ge(function(g) {
					return g.push(t, bt), qe(En, t, g);
				});
				function Fl(g, n) {
					return mg(g, Z(n, 3), lr);
				}
				function Al(g, n) {
					return mg(g, Z(n, 3), ii);
				}
				function El(g, n) {
					return g == null ? g : si(g, Z(n, 3), We);
				}
				function Il(g, n) {
					return g == null ? g : Xg(g, Z(n, 3), We);
				}
				function Ll(g, n) {
					return g && lr(g, Z(n, 3));
				}
				function Dl(g, n) {
					return g && ii(g, Z(n, 3));
				}
				function Pl(g) {
					return g == null ? [] : ps(g, xe(g));
				}
				function hl(g) {
					return g == null ? [] : ps(g, We(g));
				}
				function Mi(g, n, o) {
					var A = g == null ? t : Vr(g, n);
					return A === t ? o : A;
				}
				function dl(g, n) {
					return g != null && Rt(g, n, Va);
				}
				function Ui(g, n) {
					return g != null && Rt(g, n, ka);
				}
				var vl = mt(function(g, n, o) {
					n != null && typeof n.toString != "function" && (n = qp.call(n)), g[n] = o;
				}, Hi(ze)), yl = mt(function(g, n, o) {
					n != null && typeof n.toString != "function" && (n = qp.call(n)), le.call(g, n) ? g[n].push(o) : g[n] = [o];
				}, Z), ml = ge(vp);
				function xe(g) {
					return He(g) ? qg(g) : $i(g);
				}
				function We(g) {
					return He(g) ? qg(g, !0) : so(g);
				}
				function _l(g, n) {
					var o = {};
					return n = Z(n, 3), lr(g, function(A, I, P) {
						ur(o, n(A, I, P), A);
					}), o;
				}
				function Tl(g, n) {
					var o = {};
					return n = Z(n, 3), lr(g, function(A, I, P) {
						ur(o, I, n(A, I, P));
					}), o;
				}
				var xl = tp(function(g, n, o) {
					ss(g, n, o);
				}), En = tp(function(g, n, o, A) {
					ss(g, n, o, A);
				}), Sl = dr(function(g, n) {
					var o = {};
					if (g == null) return o;
					var A = !1;
					n = De(n, function(P) {
						return P = Nr(P, g), A || (A = P.length > 1), P;
					}), fr(g, hi(g), o), A && (o = je(o, 7, yo));
					for (var I = n.length; I--;) fi(o, n[I]);
					return o;
				});
				function bl(g, n) {
					return In(g, Is(Z(n)));
				}
				var Cl = dr(function(g, n) {
					return g == null ? {} : go(g, n);
				});
				function In(g, n) {
					if (g == null) return {};
					var o = De(hi(g), function(A) {
						return [A];
					});
					return n = Z(n), nt(g, o, function(A, I) {
						return n(A, I[0]);
					});
				}
				function wl(g, n, o) {
					n = Nr(n, g);
					var A = -1, I = n.length;
					for (I || (I = 1, g = t); ++A < I;) {
						var P = g == null ? t : g[$r(n[A])];
						P === t && (A = I, P = o), g = yr(P) ? P.call(g) : P;
					}
					return g;
				}
				function Rl(g, n, o) {
					return g == null ? g : mp(g, n, o);
				}
				function Ol(g, n, o, A) {
					return A = typeof A == "function" ? A : t, g == null ? g : mp(g, n, o, A);
				}
				var Ln = xt(xe), Dn = xt(We);
				function Nl(g, n, o) {
					var A = re(g), I = A || Ur(g) || ap(g);
					if (n = Z(n, 4), o == null) {
						var P = g && g.constructor;
						I ? o = A ? new P() : [] : Pe(g) ? o = yr(P) ? gp(Vp(g)) : {} : o = {};
					}
					return (I ? Ge : lr)(g, function(y, _, S) {
						return n(o, y, _, S);
					}), o;
				}
				function Ml(g, n) {
					return g == null ? !0 : fi(g, n);
				}
				function Ul(g, n, o) {
					return g == null ? g : ut(g, n, Ei(o));
				}
				function Bl(g, n, o, A) {
					return A = typeof A == "function" ? A : t, g == null ? g : ut(g, n, Ei(o), A);
				}
				function op(g) {
					return g == null ? [] : Js(g, xe(g));
				}
				function Hl(g) {
					return g == null ? [] : Js(g, We(g));
				}
				function Wl(g, n, o) {
					return o === t && (o = n, n = t), o !== t && (o = pr(o), o = o === o ? o : 0), n !== t && (n = pr(n), n = n === n ? n : 0), Qr(pr(g), n, o);
				}
				function zl(g, n, o) {
					return n = mr(n), o === t ? (o = n, n = 0) : o = mr(o), g = pr(g), Ka(g, n, o);
				}
				function ql(g, n, o) {
					if (o && typeof o != "boolean" && Me(g, n, o) && (n = o = t), o === t && (typeof n == "boolean" ? (o = n, n = t) : typeof g == "boolean" && (o = g, g = t)), g === t && n === t ? (g = 0, n = 1) : (g = mr(g), n === t ? (n = g, g = 0) : n = mr(n)), g > n) {
						var A = g;
						g = n, n = A;
					}
					if (o || g % 1 || n % 1) {
						var I = Wg();
						return we(g + I * (n - g + h$("1e-" + ((I + "").length - 1))), n);
					}
					return ci(g, n);
				}
				var Gl = np(function(g, n, o) {
					return n = n.toLowerCase(), g + (o ? Pn(n) : n);
				});
				function Pn(g) {
					return Bi(fe(g).toLowerCase());
				}
				function hn(g) {
					return g = fe(g), g && g.replace(e$, O$).replace(u$, "");
				}
				function Ql(g, n, o) {
					g = fe(g), n = Ve(n);
					var A = g.length;
					o = o === t ? A : Qr(ie(o), 0, A);
					var I = o;
					return o -= n.length, o >= 0 && g.slice(o, I) == n;
				}
				function Vl(g) {
					return g = fe(g), g && On.test(g) ? g.replace(Ji, N$) : g;
				}
				function kl(g) {
					return g = fe(g), g && Wn.test(g) ? g.replace(ws, "\\$&") : g;
				}
				var Kl = np(function(g, n, o) {
					return g + (o ? "-" : "") + n.toLowerCase();
				}), Jl = np(function(g, n, o) {
					return g + (o ? " " : "") + n.toLowerCase();
				}), Xl = dt("toLowerCase");
				function Zl(g, n, o) {
					g = fe(g), n = ie(n);
					var A = n ? rp(g) : 0;
					if (!n || A >= n) return g;
					var I = (n - A) / 2;
					return as(Xp(I), o) + g + as(Jp(I), o);
				}
				function Yl(g, n, o) {
					g = fe(g), n = ie(n);
					var A = n ? rp(g) : 0;
					return n && A < n ? g + as(n - A, o) : g;
				}
				function jl(g, n, o) {
					g = fe(g), n = ie(n);
					var A = n ? rp(g) : 0;
					return n && A < n ? as(n - A, o) + g : g;
				}
				function ef(g, n, o) {
					return o || n == null ? n = 0 : n && (n = +n), na(fe(g).replace(Rs, ""), n || 0);
				}
				function rf(g, n, o) {
					return (o ? Me(g, n, o) : n === t) ? n = 1 : n = ie(n), ui(fe(g), n);
				}
				function pf() {
					var g = arguments, n = fe(g[0]);
					return g.length < 3 ? n : n.replace(g[1], g[2]);
				}
				var sf = np(function(g, n, o) {
					return g + (o ? "_" : "") + n.toLowerCase();
				});
				function gf(g, n, o) {
					return o && typeof o != "number" && Me(g, n, o) && (n = o = t), o = o === t ? Je : o >>> 0, o ? (g = fe(g), g && (typeof n == "string" || n != null && !Oi(n)) && (n = Ve(n), !n && ep(g)) ? Mr(tr(g), 0, o) : g.split(n, o)) : [];
				}
				var tf = np(function(g, n, o) {
					return g + (o ? " " : "") + Bi(n);
				});
				function nf(g, n, o) {
					return g = fe(g), o = o == null ? 0 : Qr(ie(o), 0, g.length), n = Ve(n), g.slice(o, o + n.length) == n;
				}
				function $f(g, n, o) {
					var A = D.templateSettings;
					o && Me(g, n, o) && (n = t), g = fe(g), n = Ni({}, n, A, St);
					var I = Ni({}, n.imports, A.imports, St), P = xe(I), y = Js(I, P);
					Ge(P, function(K) {
						if (Zi.test(K)) throw new j(E);
					});
					var _, S, N = 0, O = n.interpolate || Rp, B = "__p += '", W = Zs((n.escape || Rp).source + "|" + O.source + "|" + (O === Xi ? Kn : Rp).source + "|" + (n.evaluate || Rp).source + "|$", "g"), Q = "//# sourceURL=" + (le.call(n, "sourceURL") ? (n.sourceURL + "").replace(/\s/g, " ") : "lodash.templateSources[" + ++E$ + "]") + `
`;
					g.replace(W, function(K, Ee, ae, Ue, Fr, Br) {
						return ae || (ae = Ue), B += g.slice(N, Br).replace(r$, M$), Ee && (_ = !0, B += `' +
__e(` + Ee + `) +
'`), Fr && (S = !0, B += `';
` + Fr + `;
__p += '`), ae && (B += `' +
((__t = (` + ae + `)) == null ? '' : __t) +
'`), N = Br + K.length, K;
					}), B += `';
`;
					var k = le.call(n, "variable") && n.variable;
					if (!k) B = `with (obj) {
` + B + `
}
`;
					else if (Zi.test(k)) throw new j(f);
					B = (S ? B.replace(bn, "") : B).replace(Cn, "$1").replace(wn, "$1;"), B = "function(" + (k || "obj") + `) {
` + (k ? "" : `obj || (obj = {});
`) + "var __t, __p = ''" + (_ ? ", __e = _.escape" : "") + (S ? `, __j = Array.prototype.join;
function print() { __p += __j.call(arguments, '') }
` : `;
`) + B + `return __p
}`;
					var ee = vn(function() {
						return ue(P, Q + "return " + B).apply(t, y);
					});
					if (ee.source = B, Ri(ee)) throw ee;
					return ee;
				}
				function af(g) {
					return fe(g).toLowerCase();
				}
				function of(g) {
					return fe(g).toUpperCase();
				}
				function cf(g, n, o) {
					if (g = fe(g), g && (o || n === t)) return Sg(g);
					if (!g || !(n = Ve(n))) return g;
					var A = tr(g), I = tr(n);
					return Mr(A, bg(A, I), Cg(A, I) + 1).join("");
				}
				function uf(g, n, o) {
					if (g = fe(g), g && (o || n === t)) return g.slice(0, Rg(g) + 1);
					if (!g || !(n = Ve(n))) return g;
					var A = tr(g);
					return Mr(A, 0, Cg(A, tr(n)) + 1).join("");
				}
				function lf(g, n, o) {
					if (g = fe(g), g && (o || n === t)) return g.replace(Rs, "");
					if (!g || !(n = Ve(n))) return g;
					var A = tr(g);
					return Mr(A, bg(A, tr(n))).join("");
				}
				function ff(g, n) {
					var o = Ar, A = Tr;
					if (Pe(n)) {
						var I = "separator" in n ? n.separator : I;
						o = "length" in n ? ie(n.length) : o, A = "omission" in n ? Ve(n.omission) : A;
					}
					g = fe(g);
					var P = g.length;
					if (ep(g)) {
						var y = tr(g);
						P = y.length;
					}
					if (o >= P) return g;
					var _ = o - rp(A);
					if (_ < 1) return A;
					var S = y ? Mr(y, 0, _).join("") : g.slice(0, _);
					if (I === t) return S + A;
					if (y && (_ += S.length - _), Oi(I)) {
						if (g.slice(_).search(I)) {
							var N, O = S;
							for (I.global || (I = Zs(I.source, fe(Yi.exec(I)) + "g")), I.lastIndex = 0; N = I.exec(O);) var B = N.index;
							S = S.slice(0, B === t ? _ : B);
						}
					} else if (g.indexOf(Ve(I), _) != _) {
						var W = S.lastIndexOf(I);
						W > -1 && (S = S.slice(0, W));
					}
					return S + A;
				}
				function Ff(g) {
					return g = fe(g), g && Rn.test(g) ? g.replace(Ki, G$) : g;
				}
				var Af = np(function(g, n, o) {
					return g + (o ? " " : "") + n.toUpperCase();
				}), Bi = dt("toUpperCase");
				function dn(g, n, o) {
					return g = fe(g), n = o ? t : n, n === t ? B$(g) ? k$(g) : S$(g) : g.match(n) || [];
				}
				var vn = ge(function(g, n) {
					try {
						return qe(g, t, n);
					} catch (o) {
						return Ri(o) ? o : new j(o);
					}
				}), Ef = dr(function(g, n) {
					return Ge(n, function(o) {
						o = $r(o), ur(g, o, Ci(g[o], g));
					}), g;
				});
				function If(g) {
					var n = g == null ? 0 : g.length, o = Z();
					return g = n ? De(g, function(A) {
						if (typeof A[1] != "function") throw new Ze(u);
						return [o(A[0]), A[1]];
					}) : [], ge(function(A) {
						for (var I = -1; ++I < n;) {
							var P = g[I];
							if (qe(P[0], this, A)) return qe(P[1], this, A);
						}
					});
				}
				function Lf(g) {
					return qa(je(g, T));
				}
				function Hi(g) {
					return function() {
						return g;
					};
				}
				function Df(g, n) {
					return g == null || g !== g ? n : g;
				}
				var Pf = yt(), hf = yt(!0);
				function ze(g) {
					return g;
				}
				function Wi(g) {
					return et(typeof g == "function" ? g : je(g, T));
				}
				function df(g) {
					return st(je(g, T));
				}
				function vf(g, n) {
					return it(g, je(n, T));
				}
				var yf = ge(function(g, n) {
					return function(o) {
						return vp(o, g, n);
					};
				}), mf = ge(function(g, n) {
					return function(o) {
						return vp(g, o, n);
					};
				});
				function zi(g, n, o) {
					var A = xe(n), I = ps(n, A);
					o == null && (!Pe(n) || !I.length && A.length) && (o = n, n = g, g = this, I = ps(n, xe(n)));
					var P = !(Pe(o) && "chain" in o) || !!o.chain, y = yr(g);
					return Ge(I, function(_) {
						var S = n[_];
						g[_] = S, y && (g.prototype[_] = function() {
							var N = this.__chain__;
							if (P || N) {
								var O = g(this.__wrapped__);
								return (O.__actions__ = Be(this.__actions__)).push({
									func: S,
									args: arguments,
									thisArg: g
								}), O.__chain__ = N, O;
							}
							return S.apply(g, Sr([this.value()], arguments));
						});
					}), g;
				}
				function _f() {
					return Te._ === this && (Te._ = Y$), this;
				}
				function qi() {}
				function Tf(g) {
					return g = ie(g), ge(function(n) {
						return gt(n, g);
					});
				}
				var xf = Li(De), Sf = Li(yg), bf = Li(Gs);
				function yn(g) {
					return mi(g) ? Qs($r(g)) : to(g);
				}
				function Cf(g) {
					return function(n) {
						return g == null ? t : Vr(g, n);
					};
				}
				var wf = _t(), Rf = _t(!0);
				function Gi() {
					return [];
				}
				function Qi() {
					return !1;
				}
				function Of() {
					return {};
				}
				function Nf() {
					return "";
				}
				function Mf() {
					return !0;
				}
				function Uf(g, n) {
					if (g = ie(g), g < 1 || g > sr) return [];
					var o = Je, A = we(g, Je);
					n = Z(n), g -= Je;
					for (var I = Ks(A, n); ++o < g;) n(o);
					return I;
				}
				function Bf(g) {
					return re(g) ? De(g, $r) : ke(g) ? [g] : Be(qt(fe(g)));
				}
				function Hf(g) {
					var n = ++X$;
					return fe(g) + n;
				}
				var Wf = $s(function(g, n) {
					return g + n;
				}, 0), zf = Di("ceil"), qf = $s(function(g, n) {
					return g / n;
				}, 1), Gf = Di("floor");
				function Qf(g) {
					return g && g.length ? rs(g, ze, gi) : t;
				}
				function Vf(g, n) {
					return g && g.length ? rs(g, Z(n, 2), gi) : t;
				}
				function kf(g) {
					return Tg(g, ze);
				}
				function Kf(g, n) {
					return Tg(g, Z(n, 2));
				}
				function Jf(g) {
					return g && g.length ? rs(g, ze, ai) : t;
				}
				function Xf(g, n) {
					return g && g.length ? rs(g, Z(n, 2), ai) : t;
				}
				var Zf = $s(function(g, n) {
					return g * n;
				}, 1), Yf = Di("round"), jf = $s(function(g, n) {
					return g - n;
				}, 0);
				function eF(g) {
					return g && g.length ? ks(g, ze) : 0;
				}
				function rF(g, n) {
					return g && g.length ? ks(g, Z(n, 2)) : 0;
				}
				return D.after = du, D.ary = en, D.assign = ol, D.assignIn = Fn, D.assignInWith = An, D.assignWith = Ni, D.at = cl, D.before = rn, D.bind = Ci, D.bindAll = Ef, D.bindKey = pn, D.castArray = Ou, D.chain = Zt, D.chunk = Go, D.compact = Qo, D.concat = Vo, D.cond = If, D.conforms = Lf, D.constant = Hi, D.countBy = eu, D.create = ul, D.curry = sn, D.curryRight = gn, D.debounce = tn, D.defaults = ll, D.defaultsDeep = fl, D.defer = vu, D.delay = yu, D.difference = ko, D.differenceBy = Ko, D.differenceWith = Jo, D.drop = Xo, D.dropRight = Zo, D.dropRightWhile = Yo, D.dropWhile = jo, D.fill = ec, D.filter = pu, D.flatMap = gu, D.flatMapDeep = tu, D.flatMapDepth = nu, D.flatten = kt, D.flattenDeep = rc, D.flattenDepth = pc, D.flip = mu, D.flow = Pf, D.flowRight = hf, D.fromPairs = sc, D.functions = Pl, D.functionsIn = hl, D.groupBy = $u, D.initial = gc, D.intersection = tc, D.intersectionBy = nc, D.intersectionWith = $c, D.invert = vl, D.invertBy = yl, D.invokeMap = ou, D.iteratee = Wi, D.keyBy = cu, D.keys = xe, D.keysIn = We, D.map = Fs, D.mapKeys = _l, D.mapValues = Tl, D.matches = df, D.matchesProperty = vf, D.memoize = Es, D.merge = xl, D.mergeWith = En, D.method = yf, D.methodOf = mf, D.mixin = zi, D.negate = Is, D.nthArg = Tf, D.omit = Sl, D.omitBy = bl, D.once = _u, D.orderBy = uu, D.over = xf, D.overArgs = Tu, D.overEvery = Sf, D.overSome = bf, D.partial = wi, D.partialRight = nn, D.partition = lu, D.pick = Cl, D.pickBy = In, D.property = yn, D.propertyOf = Cf, D.pull = uc, D.pullAll = Jt, D.pullAllBy = lc, D.pullAllWith = fc, D.pullAt = Fc, D.range = wf, D.rangeRight = Rf, D.rearg = xu, D.reject = Au, D.remove = Ac, D.rest = Su, D.reverse = Si, D.sampleSize = Iu, D.set = Rl, D.setWith = Ol, D.shuffle = Lu, D.slice = Ec, D.sortBy = hu, D.sortedUniq = vc, D.sortedUniqBy = yc, D.split = gf, D.spread = bu, D.tail = mc, D.take = _c, D.takeRight = Tc, D.takeRightWhile = xc, D.takeWhile = Sc, D.tap = Qc, D.throttle = Cu, D.thru = fs, D.toArray = un, D.toPairs = Ln, D.toPairsIn = Dn, D.toPath = Bf, D.toPlainObject = fn, D.transform = Nl, D.unary = wu, D.union = bc, D.unionBy = Cc, D.unionWith = wc, D.uniq = Rc, D.uniqBy = Oc, D.uniqWith = Nc, D.unset = Ml, D.unzip = bi, D.unzipWith = Xt, D.update = Ul, D.updateWith = Bl, D.values = op, D.valuesIn = Hl, D.without = Mc, D.words = dn, D.wrap = Ru, D.xor = Uc, D.xorBy = Bc, D.xorWith = Hc, D.zip = Wc, D.zipObject = zc, D.zipObjectDeep = qc, D.zipWith = Gc, D.entries = Ln, D.entriesIn = Dn, D.extend = Fn, D.extendWith = An, zi(D, D), D.add = Wf, D.attempt = vn, D.camelCase = Gl, D.capitalize = Pn, D.ceil = zf, D.clamp = Wl, D.clone = Nu, D.cloneDeep = Uu, D.cloneDeepWith = Bu, D.cloneWith = Mu, D.conformsTo = Hu, D.deburr = hn, D.defaultTo = Df, D.divide = qf, D.endsWith = Ql, D.eq = ar, D.escape = Vl, D.escapeRegExp = kl, D.every = ru, D.find = su, D.findIndex = Qt, D.findKey = Fl, D.findLast = iu, D.findLastIndex = Vt, D.findLastKey = Al, D.floor = Gf, D.forEach = Yt, D.forEachRight = jt, D.forIn = El, D.forInRight = Il, D.forOwn = Ll, D.forOwnRight = Dl, D.get = Mi, D.gt = Wu, D.gte = zu, D.has = dl, D.hasIn = Ui, D.head = Kt, D.identity = ze, D.includes = au, D.indexOf = ic, D.inRange = zl, D.invoke = ml, D.isArguments = Jr, D.isArray = re, D.isArrayBuffer = qu, D.isArrayLike = He, D.isArrayLikeObject = de, D.isBoolean = Gu, D.isBuffer = Ur, D.isDate = Qu, D.isElement = Vu, D.isEmpty = ku, D.isEqual = Ku, D.isEqualWith = Ju, D.isError = Ri, D.isFinite = Xu, D.isFunction = yr, D.isInteger = $n, D.isLength = Ls, D.isMap = an, D.isMatch = Zu, D.isMatchWith = Yu, D.isNaN = ju, D.isNative = el, D.isNil = pl, D.isNull = rl, D.isNumber = on, D.isObject = Pe, D.isObjectLike = he, D.isPlainObject = Sp, D.isRegExp = Oi, D.isSafeInteger = sl, D.isSet = cn, D.isString = Ds, D.isSymbol = ke, D.isTypedArray = ap, D.isUndefined = il, D.isWeakMap = gl, D.isWeakSet = tl, D.join = ac, D.kebabCase = Kl, D.last = rr, D.lastIndexOf = oc, D.lowerCase = Jl, D.lowerFirst = Xl, D.lt = nl, D.lte = $l, D.max = Qf, D.maxBy = Vf, D.mean = kf, D.meanBy = Kf, D.min = Jf, D.minBy = Xf, D.stubArray = Gi, D.stubFalse = Qi, D.stubObject = Of, D.stubString = Nf, D.stubTrue = Mf, D.multiply = Zf, D.nth = cc, D.noConflict = _f, D.noop = qi, D.now = As, D.pad = Zl, D.padEnd = Yl, D.padStart = jl, D.parseInt = ef, D.random = ql, D.reduce = fu, D.reduceRight = Fu, D.repeat = rf, D.replace = pf, D.result = wl, D.round = Yf, D.runInContext = x, D.sample = Eu, D.size = Du, D.snakeCase = sf, D.some = Pu, D.sortedIndex = Ic, D.sortedIndexBy = Lc, D.sortedIndexOf = Dc, D.sortedLastIndex = Pc, D.sortedLastIndexBy = hc, D.sortedLastIndexOf = dc, D.startCase = tf, D.startsWith = nf, D.subtract = jf, D.sum = eF, D.sumBy = rF, D.template = $f, D.times = Uf, D.toFinite = mr, D.toInteger = ie, D.toLength = ln, D.toLower = af, D.toNumber = pr, D.toSafeInteger = al, D.toString = fe, D.toUpper = of, D.trim = cf, D.trimEnd = uf, D.trimStart = lf, D.truncate = ff, D.unescape = Ff, D.uniqueId = Hf, D.upperCase = Af, D.upperFirst = Bi, D.each = Yt, D.eachRight = jt, D.first = Kt, zi(D, (function() {
					var g = {};
					return lr(D, function(n, o) {
						le.call(D.prototype, o) || (g[o] = n);
					}), g;
				})(), { chain: !1 }), D.VERSION = $, Ge([
					"bind",
					"bindKey",
					"curry",
					"curryRight",
					"partial",
					"partialRight"
				], function(g) {
					D[g].placeholder = D;
				}), Ge(["drop", "take"], function(g, n) {
					$e.prototype[g] = function(o) {
						o = o === t ? 1 : me(ie(o), 0);
						var A = this.__filtered__ && !n ? new $e(this) : this.clone();
						return A.__filtered__ ? A.__takeCount__ = we(o, A.__takeCount__) : A.__views__.push({
							size: we(o, Je),
							type: g + (A.__dir__ < 0 ? "Right" : "")
						}), A;
					}, $e.prototype[g + "Right"] = function(o) {
						return this.reverse()[g](o).reverse();
					};
				}), Ge([
					"filter",
					"map",
					"takeWhile"
				], function(g, n) {
					var o = n + 1, A = o == bp || o == ds;
					$e.prototype[g] = function(I) {
						var P = this.clone();
						return P.__iteratees__.push({
							iteratee: Z(I, 3),
							type: o
						}), P.__filtered__ = P.__filtered__ || A, P;
					};
				}), Ge(["head", "last"], function(g, n) {
					var o = "take" + (n ? "Right" : "");
					$e.prototype[g] = function() {
						return this[o](1).value()[0];
					};
				}), Ge(["initial", "tail"], function(g, n) {
					var o = "drop" + (n ? "" : "Right");
					$e.prototype[g] = function() {
						return this.__filtered__ ? new $e(this) : this[o](1);
					};
				}), $e.prototype.compact = function() {
					return this.filter(ze);
				}, $e.prototype.find = function(g) {
					return this.filter(g).head();
				}, $e.prototype.findLast = function(g) {
					return this.reverse().find(g);
				}, $e.prototype.invokeMap = ge(function(g, n) {
					return typeof g == "function" ? new $e(this) : this.map(function(o) {
						return vp(o, g, n);
					});
				}), $e.prototype.reject = function(g) {
					return this.filter(Is(Z(g)));
				}, $e.prototype.slice = function(g, n) {
					g = ie(g);
					var o = this;
					return o.__filtered__ && (g > 0 || n < 0) ? new $e(o) : (g < 0 ? o = o.takeRight(-g) : g && (o = o.drop(g)), n !== t && (n = ie(n), o = n < 0 ? o.dropRight(-n) : o.take(n - g)), o);
				}, $e.prototype.takeRightWhile = function(g) {
					return this.reverse().takeWhile(g).reverse();
				}, $e.prototype.toArray = function() {
					return this.take(Je);
				}, lr($e.prototype, function(g, n) {
					var o = /^(?:filter|find|map|reject)|While$/.test(n), A = /^(?:head|last)$/.test(n), I = D[A ? "take" + (n == "last" ? "Right" : "") : n], P = A || /^find/.test(n);
					I && (D.prototype[n] = function() {
						var y = this.__wrapped__, _ = A ? [1] : arguments, S = y instanceof $e, N = _[0], O = S || re(y), B = function(Ee) {
							var ae = I.apply(D, Sr([Ee], _));
							return A && W ? ae[0] : ae;
						};
						O && o && typeof N == "function" && N.length != 1 && (S = O = !1);
						var W = this.__chain__, Q = !!this.__actions__.length, k = P && !W, ee = S && !Q;
						if (!P && O) {
							y = ee ? y : new $e(this);
							var K = g.apply(y, _);
							return K.__actions__.push({
								func: fs,
								args: [B],
								thisArg: t
							}), new Ye(K, W);
						}
						return k && ee ? g.apply(this, _) : (K = this.thru(B), k ? A ? K.value()[0] : K.value() : K);
					});
				}), Ge([
					"pop",
					"push",
					"shift",
					"sort",
					"splice",
					"unshift"
				], function(g) {
					var n = Hp[g], o = /^(?:push|sort|unshift)$/.test(g) ? "tap" : "thru", A = /^(?:pop|shift)$/.test(g);
					D.prototype[g] = function() {
						var I = arguments;
						if (A && !this.__chain__) {
							var P = this.value();
							return n.apply(re(P) ? P : [], I);
						}
						return this[o](function(y) {
							return n.apply(re(y) ? y : [], I);
						});
					};
				}), lr($e.prototype, function(g, n) {
					var o = D[n];
					if (o) {
						var A = o.name + "";
						le.call(ip, A) || (ip[A] = []), ip[A].push({
							name: n,
							func: o
						});
					}
				}), ip[ns(t, Y).name] = [{
					name: "wrapper",
					func: t
				}], $e.prototype.clone = fa, $e.prototype.reverse = Fa, $e.prototype.value = Aa, D.prototype.at = Vc, D.prototype.chain = kc, D.prototype.commit = Kc, D.prototype.next = Jc, D.prototype.plant = Zc, D.prototype.reverse = Yc, D.prototype.toJSON = D.prototype.valueOf = D.prototype.value = jc, D.prototype.first = D.prototype.head, Ep && (D.prototype[Ep] = Xc), D;
			})();
			typeof i == "function" && typeof i.amd == "object" && i.amd ? (Te._ = Cr, i(function() {
				return Cr;
			})) : Wr ? ((Wr.exports = Cr)._ = Cr, Hs._ = Cr) : Te._ = Cr;
		}).call(p);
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
					max: 0x7fffffff,
					min: -0x80000000,
					bytes: 4
				},
				"unsigned wchar_t": {
					max: 0xffffffff,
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
					max: 0x7fffffff,
					min: -0x80000000,
					bytes: 4
				},
				"unsigned char32_t": {
					max: 0xffffffff,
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
					max: 0x7fffffff,
					min: -0x80000000,
					bytes: 4
				},
				unsigned: {
					max: 0xffffffff,
					min: 0,
					bytes: 4
				},
				long: {
					max: 0x7fffffff,
					min: -0x80000000,
					bytes: 4
				},
				"unsigned long": {
					max: 0xffffffff,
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
					max: 1 / 0,
					min: -1 / 0,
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
		const t = { handlers: {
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
				return f = t.handlers["o(+)"].default(l, u, f), t.handlers["o(=)"].default(l, u, f);
			} },
			"o(-=)": { default(l, u, f) {
				return f = t.handlers["o(-)"].default(l, u, f), t.handlers["o(=)"].default(l, u, f);
			} },
			"o(*=)": { default(l, u, f) {
				return f = t.handlers["o(*)"].default(l, u, f), t.handlers["o(=)"].default(l, u, f);
			} },
			"o(/=)": { default(l, u, f) {
				return f = t.handlers["o(/)"].default(l, u, f), t.handlers["o(=)"].default(l, u, f);
			} },
			"o(%=)": { default(l, u, f) {
				return f = t.handlers["o(%)"].default(l, u, f), t.handlers["o(=)"].default(l, u, f);
			} },
			"o(<<=)": { default(l, u, f) {
				return f = t.handlers["o(<<)"].default(l, u, f), t.handlers["o(=)"].default(l, u, f);
			} },
			"o(>>=)": { default(l, u, f) {
				return f = t.handlers["o(>>)"].default(l, u, f), t.handlers["o(=)"].default(l, u, f);
			} },
			"o(&=)": { default(l, u, f) {
				return f = t.handlers["o(&)"].default(l, u, f), t.handlers["o(=)"].default(l, u, f);
			} },
			"o(^=)": { default(l, u, f) {
				return f = t.handlers["o(^)"].default(l, u, f), t.handlers["o(=)"].default(l, u, f);
			} },
			"o(|=)": { default(l, u, f) {
				return f = t.handlers["o(|)"].default(l, u, f), t.handlers["o(=)"].default(l, u, f);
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
		e.getDefaultTypes = F, $["(char)"] = t, $["(signed char)"] = t, $["(unsigned char)"] = t, $["(short)"] = t, $["(short int)"] = t, $["(signed short)"] = t, $["(signed short int)"] = t, $["(unsigned short)"] = t, $["(unsigned short int)"] = t, $["(int)"] = t, $["(signed int)"] = t, $["(unsigned)"] = t, $["(unsigned int)"] = t, $["(long)"] = t, $["(long int)"] = t, $["(long int)"] = t, $["(signed long)"] = t, $["(signed long int)"] = t, $["(unsigned long)"] = t, $["(unsigned long int)"] = t, $["(long long)"] = t, $["(long long int)"] = t, $["(long long int)"] = t, $["(signed long long)"] = t, $["(signed long long int)"] = t, $["(unsigned long long)"] = t, $["(unsigned long long int)"] = t, $["(float)"] = t, $["(double)"] = t, $["(bool)"] = t, $.pointer = { handlers: {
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
		function p(t, $) {
			for (const F in $) $.hasOwnProperty(F) && (F in t && typeof $[F] == "object" ? p(t[F], $[F]) : t[F] = $[F]);
		}
		e.mergeConfig = p;
		var i = class {
			constructor(t) {
				this.makeOperatorFuncName = ($) => `o(${$})`, this.config = r.getDefaultConfig(), p(this.config, t), this.numericTypeOrder = r.numericTypeOrder, this.types = r.getDefaultTypes(), this.intTypeLiteral = this.primitiveType("int"), this.unsignedintTypeLiteral = this.primitiveType("unsigned int"), this.longTypeLiteral = this.primitiveType("long"), this.floatTypeLiteral = this.primitiveType("float"), this.doubleTypeLiteral = this.primitiveType("double"), this.charTypeLiteral = this.primitiveType("char"), this.unsignedcharTypeLiteral = this.primitiveType("unsigned char"), this.boolTypeLiteral = this.primitiveType("bool"), this.voidTypeLiteral = this.primitiveType("void"), this.nullPointerValue = this.makeNormalPointerValue(null), this.voidPointerType = this.normalPointerType(this.voidTypeLiteral), this.nullPointer = this.val(this.voidPointerType, this.nullPointerValue), this.scope = [{
					$name: "global",
					variables: {}
				}], this.typedefs = {};
			}
			include(t) {
				const { includes: $ } = this.config;
				if (t in $) {
					const F = $[t];
					if (this.config.loadedLibraries.includes(t)) return;
					this.config.loadedLibraries.push(t), F.load(this);
				} else this.raiseException("cannot find library: " + t);
			}
			getSize(t) {
				let $ = 0;
				if (this.isArrayType(t) && t.v.position === 0) {
					let F = 0;
					for (; F < t.v.target.length;) $ += this.getSize(t.v.target[F]), F++;
				} else $ += this.getSizeByType(t.t);
				return $;
			}
			getSizeByType(t) {
				if (this.isPointerType(t)) return this.config.limits.pointer.bytes;
				if (this.isPrimitiveType(t)) return this.config.limits[t.name].bytes;
				this.raiseException("not implemented");
			}
			getMember(t, $) {
				const F = t.t;
				if (this.isClassType(t)) {
					const l = this.getTypeSignature(F);
					if (this.types.hasOwnProperty(l)) {
						if (this.types[l].handlers.hasOwnProperty($)) return {
							t: { type: "function" },
							v: {
								defineType: F,
								name: $,
								bindThis: t
							}
						};
						{
							const u = t.v;
							if (u.members.hasOwnProperty($)) return u.members[$];
						}
					} else this.raiseException("type " + this.makeTypeString(F) + " is unknown");
				} else this.raiseException("only a class can have members");
			}
			defFunc(t, $, F, l, u, f, E, L) {
				if (f != null) {
					const h = function* (v, T, ...m) {
						v.enterScope("function " + $), u.forEach(function(U, G) {
							v.defVar(U, l[G], m[G]);
						});
						for (let U = 0, G = L.length; U < G; U++) {
							const q = L[U];
							if (m[u.length + U] != null) v.defVar(q.name, q.type, m[u.length + U]);
							else {
								const Y = yield* E.visit(E, q.expression);
								v.defVar(q.name, q.type, v.cast(q.type, Y));
							}
						}
						let w = yield* E.run(f, E.source, { scope: "function" });
						return v.isTypeEqualTo(F, v.voidTypeLiteral) ? (Array.isArray(w) && w[0] === "return" && w[1] && v.raiseException("you cannot return a value from a void function"), w = void 0) : w instanceof Array && w[0] === "return" ? w = v.cast(F, w[1]) : v.raiseException("you must return a value"), v.exitScope("function " + $), w;
					};
					this.regFunc(h, t, $, l, F, L);
				} else this.regFuncPrototype(t, $, l, F, L);
			}
			makeParametersSignature(t) {
				const $ = new Array(t.length);
				let F = 0;
				for (; F < t.length;) {
					const l = t[F];
					$[F] = this.getTypeSignature(l), F++;
				}
				return $.join(",");
			}
			getCompatibleFunc(t, $, F) {
				let l;
				const u = this.getTypeSignature(t);
				if (u in this.types) {
					const f = this.types[u].handlers;
					if ($ in f) {
						const E = F.map((h) => h.t), L = this.makeParametersSignature(E);
						if (L in f[$].functions) l = f[$].functions[L];
						else {
							const h = [], v = f[$].reg;
							if (Object.keys(v).forEach((T) => {
								let m;
								const w = v[T], U = w.args;
								let G;
								const { optionalArgs: q } = w;
								if (U[U.length - 1] === "?" && U.length - 1 <= E.length ? (m = E.slice(0, U.length - 1), G = U.slice(0, -1)) : (m = E, G = U), G.length <= m.length) {
									let Y = !0, J = 0;
									for (; Y && J < G.length;) Y = this.castable(m[J], G[J]), J++;
									for (; Y && J < m.length;) Y = this.castable(m[J], q[J - G.length].type), J++;
									Y && h.push(f[$].functions[this.makeParametersSignature(w.args)]);
								}
							}), h.length === 0) if ("#default" in f[$]) l = f[$].functions["#default"];
							else {
								const T = E.map((m) => this.makeTypeString(m)).join(",");
								this.raiseException("no method " + $ + " in " + this.makeTypeString(t) + " accepts " + T);
							}
							else h.length > 1 ? this.raiseException("ambiguous method invoking, " + h.length + " compatible methods") : l = h[0];
						}
					} else this.raiseException("method " + $ + " is not defined in " + this.makeTypeString(t));
				} else this.raiseException("type " + this.makeTypeString(t) + " is unknown");
				return l == null && this.raiseException("method " + $ + " does not seem to be implemented"), l;
			}
			matchVarArg(t, $) {
				for (let F in t) if (F[F.length - 1] === "?" && (F = F.slice(0, -1), $.startsWith(F))) return t.functions[F];
				return null;
			}
			getFunc(t, $, F) {
				if (t !== "global" && (this.isPointerType(t) || this.isFunctionType(t))) {
					let u;
					this.isArrayType(t) ? u = "pointer_array" : this.isFunctionType(t) ? u = "function" : u = "pointer_normal";
					let f = null;
					if ($ in this.types[u].handlers ? f = this.types[u].handlers : $ in this.types.pointer.handlers && (f = this.types.pointer.handlers), f) {
						const E = this.makeParametersSignature(F);
						let L;
						if (f[$].functions != null && E in f[$].functions) return f[$].functions[E];
						if ((L = this.matchVarArg(f[$], E)) !== null) return L;
						if (f[$].default) return f[$].default;
						this.raiseException("no method " + $ + " in " + this.makeTypeString(t) + " accepts (" + E + ")");
					}
				}
				const l = this.getTypeSignature(t);
				if (l in this.types) {
					const u = this.types[l].handlers;
					if ($ in u) {
						const f = this.makeParametersSignature(F);
						let E;
						if (u[$].functions != null && f in u[$].functions) return u[$].functions[f];
						if ((E = this.matchVarArg(u[$], f)) !== null) return E;
						if (u[$].default) return u[$].default;
						this.raiseException("no method " + $ + " in " + this.makeTypeString(t) + " accepts (" + f + ")");
					} else this.raiseException("method " + $ + " is not defined in " + this.makeTypeString(t));
				} else t !== "global" && this.isPointerType(t) ? this.raiseException("this pointer has no proper method overload") : this.raiseException("type " + this.makeTypeString(t) + " is not defined");
			}
			regOperator(t, $, F, l, u) {
				return this.regFunc(t, $, this.makeOperatorFuncName(F), l, u);
			}
			regFuncPrototype(t, $, F, l, u) {
				const f = this.getTypeSignature(t);
				if (f in this.types) {
					const E = this.types[f].handlers;
					$ in E || (E[$] = {
						functions: {},
						reg: {}
					}), "reg" in E[$] || (E[$].reg = {});
					const L = this.makeParametersSignature(F);
					L in E[$] && this.raiseException("method " + $ + " with parameters (" + L + ") is already defined");
					const h = this.functionType(l, F);
					t === "global" && this.defVar($, h, this.val(h, this.makeFunctionPointerValue(null, $, t, F, l))), E[$].functions[L] = null, E[$].reg[L] == null && (E[$].reg[L] = {
						args: F,
						optionalArgs: u
					});
				} else this.raiseException("type " + this.makeTypeString(t) + " is unknown");
			}
			regFunc(t, $, F, l, u, f) {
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
					const v = this.functionType(u, l);
					if ($ === "global") if (this.varAlreadyDefined(F)) {
						const T = this.scope[0].variables[F];
						if (this.isFunctionType(T)) {
							const m = T.v;
							m.target !== null ? this.raiseException("global method " + F + " with parameters (" + h + ") is already defined") : m.target = t;
						} else this.raiseException(F + " is already defined as " + this.makeTypeString(T.t));
					} else this.defVar(F, v, this.val(v, this.makeFunctionPointerValue({
						t: {
							type: "function",
							retType: u,
							signature: l
						},
						v: {
							bindThis: null,
							defineType: $,
							name: F,
							target: t
						}
					}, F, $, l, u)));
					L[F].functions[h] = t, L[F].reg[h] = {
						args: l,
						optionalArgs: f
					};
				} else this.raiseException("type " + this.makeTypeString($) + " is unknown");
			}
			registerTypedef(t, $) {
				return this.typedefs[$] = t;
			}
			promoteNumeric(t, $) {
				if (this.isNumericType(t) && this.isNumericType($)) {
					if (this.isTypeEqualTo(t, $)) return this.isTypeEqualTo(t, this.boolTypeLiteral) ? this.intTypeLiteral : this.isTypeEqualTo(t, this.charTypeLiteral) ? this.intTypeLiteral : this.isTypeEqualTo(t, this.unsignedcharTypeLiteral) ? this.unsignedintTypeLiteral : t;
					if (this.isIntegerType(t) && this.isIntegerType($)) {
						let F;
						const l = this.getSignedType(t), u = this.getSignedType($);
						return this.isTypeEqualTo(l, u) ? F = l : this.numericTypeOrder.indexOf(l.name) <= this.numericTypeOrder.indexOf(u.name) ? this.isUnsignedType(t) && this.isUnsignedType($) ? F = $ : F = u : this.isUnsignedType(t) && this.isUnsignedType($) ? F = t : F = l, F;
					} else {
						if (!this.isIntegerType(t) && this.isIntegerType($)) return t;
						if (this.isIntegerType(t) && !this.isIntegerType($)) return $;
						if (!this.isIntegerType(t) && !this.isIntegerType($)) return this.primitiveType("double");
					}
				} else this.raiseException("you cannot promote (to) a non numeric type");
			}
			readVar(t) {
				let $ = this.scope.length - 1;
				for (; $ >= 0;) {
					const F = this.scope[$];
					if (F.variables[t] != null) return F.variables[t];
					$--;
				}
				this.raiseException("variable " + t + " does not exist");
			}
			varAlreadyDefined(t) {
				return t in this.scope[this.scope.length - 1];
			}
			defVar(t, $, F) {
				this.varAlreadyDefined(t) && this.raiseException("variable " + t + " already defined");
				const l = this.scope[this.scope.length - 1];
				F = this.clone(this.cast($, F), !0), F === void 0 ? (l.variables[t] = this.defaultValue($), l.variables[t].left = !0) : (l.variables[t] = F, l.variables[t].left = !0);
			}
			booleanToNumber(t) {
				return typeof t == "boolean" ? t ? 1 : 0 : t;
			}
			inrange(t, $, F) {
				if (this.isPrimitiveType(t)) {
					$ = this.booleanToNumber($);
					const l = this.config.limits[t.name], u = !($ <= l.max && $ >= l.min);
					if (F && u) {
						if (this.isUnsignedType(t)) return this.config.unsigned_overflow === "error" ? (this.raiseException(F), !1) : (this.config.unsigned_overflow === "warn" && console.error(F), !0);
						this.raiseException(F);
					}
					return !u;
				} else return !0;
			}
			ensureUnsigned(t, $) {
				if ($ = this.booleanToNumber($), this.isUnsignedType(t)) {
					const F = this.config.limits[t.name], l = F.max - F.min;
					$ < F.min && ($ += l * Math.ceil((F.min - $) / l)), $ > F.max && ($ = ($ - F.min) % l + F.min);
				}
				return $;
			}
			isNumericType(t) {
				return typeof t == "string" ? this.isFloatType(t) || this.isIntegerType(t) : "t" in t ? t.t !== "dummy" && this.isNumericType(t.t) : this.isFloatType(t) || this.isIntegerType(t);
			}
			isUnsignedType(t) {
				if (typeof t == "string") switch (t) {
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
				else return t.type === "primitive" && this.isUnsignedType(t.name);
			}
			isIntegerType(t) {
				return typeof t == "string" ? this.config.charTypes.includes(t) || this.config.intTypes.includes(t) : "t" in t ? this.isIntegerType(t.t) : t.type === "primitive" && this.isIntegerType(t.name);
			}
			isFloatType(t) {
				if (typeof t == "string") switch (t) {
					case "float":
					case "double": return !0;
					default: return !1;
				}
				else return "t" in t ? this.isFloatType(t.t) : t.type === "primitive" && this.isFloatType(t.name);
			}
			getSignedType(t) {
				if (t.type === "primitive") return this.primitiveType(t.name.replace("unsigned", "").trim());
				this.raiseException("Cannot get signed type from non-primitive type " + this.makeTypeString(t));
			}
			castable(t, $) {
				if (t === "dummy" || $ === "dummy") {
					this.raiseException("Unexpected dummy");
					return;
				}
				return this.isTypeEqualTo(t, $) ? !0 : this.isPrimitiveType(t) && this.isPrimitiveType($) ? this.isNumericType($) && this.isNumericType(t) : this.isPointerType(t) && this.isPointerType($) ? this.isFunctionType(t) ? this.isPointerType($) : !this.isFunctionType($) : ((this.isClassType(t) || this.isClassType($)) && this.raiseException("not implemented"), !1);
			}
			cast(t, $) {
				let F;
				if ($.t === "dummy") {
					this.raiseException(this.makeValString($) + " is dummy");
					return;
				}
				if (this.isTypeEqualTo($.t, t)) return $;
				if (this.isPrimitiveType(t) && this.isPrimitiveType($.t)) {
					if (t.name === "bool") return this.val(t, $.v ? 1 : 0);
					if (["float", "double"].includes(t.name)) {
						if (!this.isNumericType($)) this.raiseException("cannot cast " + this.makeTypeString($.t) + " to " + this.makeTypeString(t));
						else if (this.inrange(t, $.v, "overflow when casting " + this.makeTypeString($.t) + " to " + this.makeTypeString(t))) return $.v = this.ensureUnsigned(t, $.v), this.val(t, $.v);
					} else {
						if (t.name.slice(0, 8) === "unsigned") {
							if (!this.isNumericType($)) this.raiseException("cannot cast " + this.makeTypeString($.t) + " to " + this.makeTypeString(t));
							else if ($.v < 0) {
								const { bytes: l } = this.config.limits[t.name];
								let u = this.booleanToNumber($.v) & (1 << 8 * l) - 1;
								if (this.inrange(t, u, `cannot cast negative value ${u} to ` + this.makeTypeString(t))) return u = this.ensureUnsigned(t, u), this.val(t, u);
							}
						}
						if (!this.isNumericType($)) this.raiseException("cannot cast " + this.makeTypeString($.t) + " to " + this.makeTypeString(t));
						else if (this.isFloatType($)) {
							if (F = $.v > 0 ? Math.floor(this.booleanToNumber($.v)) : Math.ceil(this.booleanToNumber($.v)), this.inrange(t, F, "overflow when casting " + this.makeValString($) + " to " + this.makeTypeString(t))) return F = this.ensureUnsigned(t, F), this.val(t, F);
						} else if (this.inrange(t, $.v, "overflow when casting " + this.makeValString($) + " to " + this.makeTypeString(t))) return $.v = this.ensureUnsigned(t, $.v), this.val(t, $.v);
					}
				} else if (this.isPointerType(t)) if (this.isArrayType($)) if (this.isNormalPointerType(t)) {
					if (this.isTypeEqualTo(t.targetType, $.t.eleType)) return $;
					this.raiseException(this.makeTypeString(t.targetType) + " is not equal to array element type " + this.makeTypeString($.t.eleType));
				} else if (this.isArrayType(t)) {
					if (this.isTypeEqualTo(t.eleType, $.t.eleType)) return $;
					this.raiseException("array element type " + this.makeTypeString(t.eleType) + " is not equal to array element type " + this.makeTypeString($.t.eleType));
				} else this.raiseException("cannot cast a function to a regular pointer");
				else if (this.isNormalPointerType(t)) if (this.isNormalPointerType($)) {
					if (this.isTypeEqualTo(t.targetType, $.t.targetType)) return $;
					this.raiseException(this.makeTypeString(t.targetType) + " is not equal to " + this.makeTypeString($.t.targetType));
				} else this.raiseException(this.makeTypeString($.t) + " is not a normal porinter");
				else if (this.isArrayType(t)) if (this.isNormalPointerType($)) {
					if (this.isTypeEqualTo(t.eleType, $.t.targetType)) return $;
					this.raiseException("array element type " + this.makeTypeString(t.eleType) + " is not equal to " + this.makeTypeString($.t.targetType));
				} else this.raiseException(this.makeTypeString($.t) + " is not a normal porinter");
				else this.raiseException("cannot cast a function to a regular pointer");
				else if (this.isFunctionType(t)) {
					if (this.isFunctionType($.t)) return this.val($.t, $.v);
					this.raiseException("cannot cast a regular pointer to a function");
				} else if (this.isClassType(t)) this.raiseException("not implemented");
				else {
					if (this.isClassType($.t)) return $ = this.getCompatibleFunc($.t, this.makeOperatorFuncName(t.name), [])(this, $), $;
					this.raiseException("cast failed from type " + this.makeTypeString(t) + " to " + this.makeTypeString($.t));
				}
			}
			clone(t, $) {
				return this.val(t.t, t.v, !1, $);
			}
			enterScope(t) {
				this.scope.push({
					$name: t,
					variables: {}
				});
			}
			exitScope(t) {
				for (;;) {
					const $ = this.scope.pop();
					if (!t || !(this.scope.length > 1) || $.$name === t) break;
				}
			}
			val(t, $, F = !1, l = !1) {
				if (this.isNumericType(t)) {
					let u;
					l && (typeof $ != "number" || isNaN($)) ? u = !1 : u = !0, u && (this.inrange(t, $, `overflow of ${this.makeValString({
						t,
						v: $
					})}`), $ = this.ensureUnsigned(t, $));
				}
				return F === void 0 && (F = !1), {
					t,
					v: $,
					left: F
				};
			}
			isTypeEqualTo(t, $) {
				if (t === "?" || $ === "?") return t === $;
				if (t.type === $.type) switch (t.type) {
					case "primitive": return t.name === $.name;
					case "class": return t.name === $.name;
					case "pointer":
						if ($ = $, t.ptrType === $.ptrType || t.ptrType !== "function" && $.ptrType !== "function") switch (t.ptrType) {
							case "array": return this.isTypeEqualTo(t.eleType, $.eleType || $.targetType);
							case "function": return this.isTypeEqualTo(t.targetType, $.targetType);
							case "normal": return this.isTypeEqualTo(t.targetType, $.eleType || $.targetType);
						}
						break;
					case "function": if (this.isTypeEqualTo(t.retType, $.retType) && t.signature.length === $.signature.length) return t.signature.every((F, l, u) => this.isTypeEqualTo(F, $.signature[l]));
				}
				return t === $;
			}
			isBoolType(t) {
				return typeof t == "string" ? t === "bool" : t.type === "primitive" && this.isBoolType(t.name);
			}
			isVoidType(t) {
				return typeof t == "string" ? t === "void" : t.type === "primitive" && this.isVoidType(t.name);
			}
			isPrimitiveType(t) {
				return typeof t == "string" ? this.isNumericType(t) || this.isBoolType(t) || this.isVoidType(t) : "t" in t ? t.t !== "dummy" && this.isPrimitiveType(t.t) : this.isNumericType(t) || this.isBoolType(t) || this.isVoidType(t);
			}
			isArrayType(t) {
				return "t" in t ? t.t !== "dummy" && this.isArrayType(t.t) : this.isPointerType(t) && t.ptrType === "array";
			}
			isArrayElementType(t) {
				return t.t !== "dummy" && "array" in t.t;
			}
			isFunctionPointerType(t) {
				return "t" in t ? t.t !== "dummy" && this.isFunctionPointerType(t.t) : this.isPointerType(t) && t.ptrType === "function";
			}
			isFunctionType(t) {
				return "t" in t ? t.t !== "dummy" && this.isFunctionType(t.t) : t.type === "function";
			}
			isNormalPointerType(t) {
				return "t" in t ? t.t !== "dummy" && this.isNormalPointerType(t.t) : this.isPointerType(t) && t.ptrType === "normal";
			}
			isPointerType(t) {
				return "t" in t ? t.t !== "dummy" && this.isPointerType(t.t) : t.type === "pointer";
			}
			isClassType(t) {
				return "t" in t ? t.t !== "dummy" && this.isClassType(t.t) : t.type === "class";
			}
			arrayPointerType(t, $) {
				return {
					type: "pointer",
					ptrType: "array",
					eleType: t,
					size: $
				};
			}
			makeArrayPointerValue(t, $) {
				return {
					target: t,
					position: $
				};
			}
			functionPointerType(t, $) {
				return {
					type: "pointer",
					ptrType: "function",
					targetType: this.functionType(t, $)
				};
			}
			functionType(t, $) {
				return {
					type: "function",
					retType: t,
					signature: $
				};
			}
			makeFunctionPointerValue(t, $, F, l, u) {
				return {
					target: t,
					name: $,
					defineType: F,
					args: l,
					retType: u
				};
			}
			normalPointerType(t) {
				return t.type === "function" ? {
					type: "pointer",
					ptrType: "function",
					targetType: t
				} : {
					type: "pointer",
					ptrType: "normal",
					targetType: t
				};
			}
			makeNormalPointerValue(t) {
				return { target: t };
			}
			simpleType(t) {
				if (Array.isArray(t)) if (t.length > 1) {
					const $ = t.filter((F) => !this.config.specifiers.includes(F)).join(" ");
					return this.simpleType($);
				} else return this.typedefs[t[0]] || this.simpleType(t[0]);
				else {
					if (this.isPrimitiveType(t)) return this.primitiveType(t);
					{
						const $ = {
							type: "class",
							name: t
						};
						if (this.getTypeSignature($) in this.types) return $;
						this.raiseException("type " + t + " is not defined");
					}
				}
			}
			newClass(t, $) {
				const F = {
					type: "class",
					name: t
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
			primitiveType(t) {
				return {
					type: "primitive",
					name: t
				};
			}
			isCharType(t) {
				return "name" in t && this.config.charTypes.indexOf(t.name) !== -1;
			}
			isStringType(t) {
				return "t" in t ? this.isStringType(t.t) : this.isArrayType(t) && this.isCharType(t.eleType);
			}
			getStringFromCharArray(t) {
				if (this.isStringType(t.t)) {
					const { target: $ } = t.v;
					let F = "", l = 0;
					for (; l < $.length;) {
						const u = $[l];
						if (u.v === 0) break;
						F += String.fromCharCode(u.v), l++;
					}
					return F;
				} else this.raiseException("target is not a string");
			}
			makeCharArrayFromString(t, $) {
				$ || ($ = "char");
				const F = this.primitiveType($), l = this.arrayPointerType(F, t.length + 1), u = this.val(F, 0);
				return {
					t: l,
					v: {
						target: t.split("").map((f) => this.val(F, f.charCodeAt(0))).concat([u]),
						position: 0
					}
				};
			}
			getTypeSignature(t) {
				if (typeof t == "string") return t;
				let $;
				return t.type === "primitive" ? $ = "(" + t.name + ")" : t.type === "class" ? $ = "[" + t.name + "]" : t.type === "pointer" ? ($ = "{", t.ptrType === "normal" ? $ += "!" + this.getTypeSignature(t.targetType) : t.ptrType === "array" && ($ += "!" + this.getTypeSignature(t.eleType)), $ += "}") : t.type === "function" && ($ = "#" + this.getTypeSignature(t.retType) + "!" + t.signature.map((F) => this.getTypeSignature(F)).join(",")), $;
			}
			makeTypeString(t) {
				let $;
				return typeof t == "string" ? $ = "$" + t : t.type === "primitive" || t.type === "class" ? $ = t.name : t.type === "pointer" && ($ = "", t.ptrType === "normal" ? $ += this.makeTypeString(t.targetType) + "*" : t.ptrType === "array" ? $ += this.makeTypeString(t.eleType) + `[${t.size}]` : t.ptrType === "function" && ($ += this.makeTypeString(t.targetType.retType) + "(*f)(" + t.targetType.signature.map((F) => this.makeTypeString(F)).join(",") + ")")), $;
			}
			makeValueString(t, $) {
				let F;
				if ($ || ($ = {}), this.isPrimitiveType(t)) this.isTypeEqualTo(t.t, this.charTypeLiteral) ? F = "'" + String.fromCharCode(t.v) + "'" : this.isBoolType(t.t) ? F = t.v !== 0 ? "true" : "false" : F = t.v.toString();
				else if (this.isPointerType(t)) if (this.isFunctionType(t.t)) F = "<function>";
				else if (this.isArrayType(t)) if (this.isTypeEqualTo(t.t.eleType, this.charTypeLiteral)) F = "\"" + this.getStringFromCharArray(t) + "\"";
				else if ($.noArray) F = "[...]";
				else {
					$.noArray = !0;
					const l = [];
					for (let u = t.v.position, f = t.v.target.length, E = t.v.position <= f; E ? u < f : u > f; E ? u++ : u--) l.push(this.makeValueString(t.v.target[u], $));
					F = "[" + l.join(",") + "]";
				}
				else this.isNormalPointerType(t) ? $.noPointer ? F = "->?" : ($.noPointer = !0, F = "->" + this.makeValueString(t.v.target)) : this.raiseException("unknown pointer type");
				else this.isClassType(t) && (F = "<object>");
				return F;
			}
			makeValString(t) {
				return this.makeValueString(t) + "(" + this.makeTypeString(t.t) + ")";
			}
			defaultValue(t, $ = !1) {
				if (t.type === "primitive") return this.val(t, NaN, $, !0);
				if (t.type === "class") {
					const F = this.val(t, { members: {} }, $);
					return this.types[this.getTypeSignature(t)].cConstructor(this, F), F;
				} else if (t.type === "pointer") {
					if (t.ptrType === "normal") return this.val(t, this.makeNormalPointerValue(null), $);
					if (t.ptrType === "array") {
						const F = [];
						for (let l = 0, u = t.size, f = 0 <= u; f ? l < u : l > u; f ? l++ : l--) F[l] = this.defaultValue(t.eleType, !0);
						return this.val(t, this.makeArrayPointerValue(F, 0), $);
					} else if (t.ptrType === "function") return this.val(this.functionPointerType(t.targetType.retType, t.targetType.signature), this.makeFunctionPointerValue(null, null, null, t.targetType.signature, t.targetType.retType));
				}
			}
			raiseException(t, $) {
				if (this.interp) {
					$ == null && ({currentNode: $} = this.interp);
					const F = (() => {
						if ($ != null) {
							const l = $.sLine, u = $.sColumn;
							return l + ":" + u;
						} else return "<position unavailable>";
					})();
					throw new Error(F + " " + t);
				} else throw new Error(t);
			}
		};
		e.CRuntime = i;
	})), require_interpreter = __commonJSMin(((e) => {
		Object.defineProperty(e, "__esModule", { value: !0 }), e.Interpreter = e.BaseInterpreter = void 0;
		const r = function* () {
			return yield null;
		}, p = r(), i = (u) => u?.constructor === p.constructor, t = (u) => u?.constructor === r.constructor;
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
							const v = E.ExternalDeclarations[h];
							yield* f.visit(f, v), h++;
						}
					},
					*DirectDeclarator(f, E, L) {
						({rt: u} = f);
						let { basetype: h } = L;
						if (h = f.buildRecursivePointerType(E.Pointer, h, 0), E.right.length === 1) {
							let v;
							const T = E.right[0];
							let m = null;
							if (T.type === "DirectDeclarator_modifier_ParameterTypeList" ? (m = T.ParameterTypeList, {varargs: v} = m) : T.type === "DirectDeclarator_modifier_IdentifierList" && T.IdentifierList === null && (m = T.ParameterTypeList), m != null) {
								const w = [];
								for (const U of m.ParameterList) {
									const G = u.simpleType(U.DeclarationSpecifiers);
									let q;
									if (U.Declarator != null) {
										const Y = U.Declarator.Pointer;
										if (q = f.buildRecursivePointerType(Y, G, 0), U.Declarator.right != null && U.Declarator.right.length > 0) {
											const J = [];
											for (let oe = 0; oe < U.Declarator.right.length; oe++) {
												let ne = U.Declarator.right[oe];
												ne.type !== "DirectDeclarator_modifier_array" && u.raiseException("unacceptable array initialization", ne), ne.Expression !== null ? ne = u.cast(u.intTypeLiteral, yield* f.visit(f, ne.Expression, L)).v : oe > 0 ? u.raiseException("multidimensional array must have bounds for all dimensions except the first", ne) : ne = -1, J.push(ne);
											}
											q = f.arrayType(J, q);
										}
									} else q = G;
									w.push(q);
								}
								h = u.functionType(h, w);
							}
						}
						if (E.right.length > 0 && E.right[0].type === "DirectDeclarator_modifier_array") {
							const v = [];
							for (let T = 0; T < E.right.length; T++) {
								let m = E.right[T];
								m.type !== "DirectDeclarator_modifier_array" && u.raiseException("unacceptable array initialization", m), m.Expression !== null ? m = u.cast(u.intTypeLiteral, yield* f.visit(f, m.Expression, L)).v : T > 0 ? u.raiseException("multidimensional array must have bounds for all dimensions except the first", m) : m = -1, v.push(m);
							}
							h = f.arrayType(v, h);
						}
						if (E.left.type === "Identifier") return {
							type: h,
							name: E.left.Identifier
						};
						{
							const v = L.basetype;
							L.basetype = h;
							const T = yield* f.visit(f, E.left, L);
							return L.basetype = v, T;
						}
					},
					*TypedefDeclaration(f, E, L) {
						({rt: u} = f);
						const h = u.simpleType(E.DeclarationSpecifiers), v = L.basetype;
						L.basetype = h;
						for (const T of E.Declarators) {
							const { type: m, name: w } = yield* f.visit(f, T, L);
							u.registerTypedef(m, w);
						}
						L.basetype = v;
					},
					*FunctionDefinition(f, E, L) {
						({rt: u} = f);
						const { scope: h } = L, v = E.Declarator.left.Identifier;
						let T = u.simpleType(E.DeclarationSpecifiers);
						const m = E.Declarator.Pointer;
						T = f.buildRecursivePointerType(m, T, 0);
						const w = [], U = [], G = [];
						let q, Y;
						E.Declarator.right.type === "DirectDeclarator_modifier_ParameterTypeList" ? (q = E.Declarator.right.ParameterTypeList, {varargs: Y} = q) : E.Declarator.right.type === "DirectDeclarator_modifier_IdentifierList" && E.Declarator.right.IdentifierList === null ? q = { ParameterList: [] } : u.raiseException("unacceptable argument list", E.Declarator.right);
						let J = 0;
						for (; J < q.ParameterList.length;) {
							const ne = q.ParameterList[J];
							ne.Declarator == null && u.raiseException("missing declarator for argument", ne);
							const Fe = ne.Declarator.Initializers, Ce = ne.Declarator.Declarator.Pointer, Oe = u.simpleType(ne.DeclarationSpecifiers);
							let Se = f.buildRecursivePointerType(Ce, Oe, 0);
							const _e = ne.Declarator.Declarator.left.Identifier;
							if (ne.Declarator.Declarator.right.length > 0) {
								const Ar = [];
								let Tr = 0;
								for (; Tr < ne.Declarator.Declarator.right.length;) {
									let Ke = ne.Declarator.Declarator.right[Tr];
									Ke.type !== "DirectDeclarator_modifier_array" && u.raiseException("unacceptable array initialization", Ke), Ke.Expression !== null ? Ke = u.cast(u.intTypeLiteral, yield* f.visit(f, Ke.Expression, L)).v : Tr > 0 ? u.raiseException("multidimensional array must have bounds for all dimensions except the first", Ke) : Ke = -1, Ar.push(Ke), Tr++;
								}
								Se = f.arrayType(Ar, Se);
							}
							Fe != null ? G.push({
								type: Se,
								name: _e,
								expression: Fe.Expression
							}) : (G.length > 0 && u.raiseException("all default arguments must be at the end of arguments list", ne), w.push(Se), U.push(_e)), J++;
						}
						const oe = E.CompoundStatement;
						u.defFunc(h, v, T, w, U, oe, f, G);
					},
					*Declaration(f, E, L) {
						({rt: u} = f);
						const h = u.simpleType(E.DeclarationSpecifiers);
						for (const v of E.InitDeclaratorList) {
							let T = v.Initializers;
							if (v.Declarator.right.length > 0 && v.Declarator.right[0].type === "DirectDeclarator_modifier_array") {
								const m = [];
								for (let q = 0; q < v.Declarator.right.length; q++) {
									let Y = v.Declarator.right[q];
									if (Y.Expression !== null) Y = u.cast(u.intTypeLiteral, yield* f.visit(f, Y.Expression, L)).v;
									else if (q > 0) u.raiseException("multidimensional array must have bounds for all dimensions except the first", Y);
									else if (T.type === "Initializer_expr") {
										const J = yield* f.visit(f, T, L);
										u.isCharType(h) && u.isArrayType(J) && u.isCharType(J.t.eleType) ? (Y = J.v.target.length, T = {
											type: "Initializer_array",
											Initializers: J.v.target.map((oe) => ({
												type: "Initializer_expr",
												shorthand: oe
											}))
										}) : u.raiseException("cannot initialize an array to " + u.makeValString(J), T);
									} else Y = T.Initializers.length;
									m.push(Y);
								}
								L.node = T, T = yield* f.arrayInit(m, T, h, L), delete L.node;
								const w = L.basetype;
								L.basetype = h;
								const { name: U, type: G } = yield* f.visit(f, v.Declarator, L);
								L.basetype = w, u.defVar(U, T.t, T);
							} else {
								const m = L.basetype;
								L.basetype = h;
								const { name: w, type: U } = yield* f.visit(f, v.Declarator, L);
								L.basetype = m, T == null ? T = u.defaultValue(U, !0) : T = yield* f.visit(f, T.Expression), u.defVar(w, U, T);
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
						const v = E.Statements;
						let T, m;
						const w = L.scope;
						if (L.scope === "SelectionStatement_switch") {
							L.scope = "SelectionStatement_switch_cs", u.enterScope(L.scope);
							let U = !1;
							for (m = 0; m < v.length;) {
								if (h = v[m], h.type === "Label_case" || h.type === "Label_default") T = yield* f.visit(f, h, L), T[1] && (U = !0);
								else if (U && (T = yield* f.visit(f, h, L), T instanceof Array)) return T;
								m++;
							}
							u.exitScope(L.scope), L.scope = w;
						} else {
							L.scope = "CompoundStatement", u.enterScope(L.scope);
							for (h of v) if (T = yield* f.visit(f, h, L), T instanceof Array) break;
							return u.exitScope(L.scope), L.scope = w, T;
						}
					},
					*ExpressionStatement(f, E, L) {
						({rt: u} = f), E.Expression != null && (yield* f.visit(f, E.Expression, L));
					},
					*SelectionStatement_if(f, E, L) {
						({rt: u} = f);
						const h = L.scope;
						L.scope = "SelectionStatement_if", u.enterScope(L.scope);
						const v = yield* f.visit(f, E.Expression, L);
						let T;
						return u.cast(u.boolTypeLiteral, v).v ? T = yield* f.visit(f, E.Statement, L) : E.ElseStatement && (T = yield* f.visit(f, E.ElseStatement, L)), u.exitScope(L.scope), L.scope = h, T;
					},
					*SelectionStatement_switch(f, E, L) {
						({rt: u} = f);
						const h = L.scope;
						L.scope = "SelectionStatement_switch", u.enterScope(L.scope);
						const v = yield* f.visit(f, E.Expression, L), T = L.switch;
						L.switch = v;
						const m = yield* f.visit(f, E.Statement, L);
						L.switch = T;
						let w;
						return m instanceof Array && m[0] !== "break" && (w = m), u.exitScope(L.scope), L.scope = h, w;
					},
					*IterationStatement_while(f, E, L) {
						let h;
						({rt: u} = f);
						const v = L.scope;
						for (L.scope = "IterationStatement_while", u.enterScope(L.scope);;) {
							if (E.Expression != null) {
								let m = yield* f.visit(f, E.Expression, L);
								if (m = u.cast(u.boolTypeLiteral, m).v, !m) break;
							}
							const T = yield* f.visit(f, E.Statement, L);
							if (T instanceof Array) {
								let m;
								switch (T[0]) {
									case "break":
										m = !0;
										break;
									case "return": h = T, m = !0;
								}
								if (m) break;
							}
						}
						return u.exitScope(L.scope), L.scope = v, h;
					},
					*IterationStatement_do(f, E, L) {
						let h;
						({rt: u} = f);
						const v = L.scope;
						for (L.scope = "IterationStatement_do", u.enterScope(L.scope);;) {
							const T = yield* f.visit(f, E.Statement, L);
							if (T instanceof Array) {
								let m;
								switch (T[0]) {
									case "break":
										m = !0;
										break;
									case "return": h = T, m = !0;
								}
								if (m) break;
							}
							if (E.Expression != null) {
								let m = yield* f.visit(f, E.Expression, L);
								if (m = u.cast(u.boolTypeLiteral, m).v, !m) break;
							}
						}
						return u.exitScope(L.scope), L.scope = v, h;
					},
					*IterationStatement_for(f, E, L) {
						let h;
						({rt: u} = f);
						const v = L.scope;
						for (L.scope = "IterationStatement_for", u.enterScope(L.scope), E.Initializer && (E.Initializer.type === "Declaration" ? yield* f.visit(f, E.Initializer, L) : yield* f.visit(f, E.Initializer, L));;) {
							if (E.Expression != null) {
								let m = yield* f.visit(f, E.Expression, L);
								if (m = u.cast(u.boolTypeLiteral, m).v, !m) break;
							}
							const T = yield* f.visit(f, E.Statement, L);
							if (T instanceof Array) {
								let m;
								switch (T[0]) {
									case "break":
										m = !0;
										break;
									case "return": h = T, m = !0;
								}
								if (m) break;
							}
							E.Loop && (yield* f.visit(f, E.Loop, L));
						}
						return u.exitScope(L.scope), L.scope = v, h;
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
						const h = yield* f.visit(f, E.Expression, L), v = yield* f.visit(f, E.index, L), T = u.getFunc(h.t, u.makeOperatorFuncName("[]"), [v.t])(u, h, v);
						return i(T) ? yield* T : T;
					},
					*PostfixExpression_MethodInvocation(f, E, L) {
						let h;
						({rt: u} = f);
						const v = yield* f.visit(f, E.Expression, L), T = yield* (function* () {
							const w = [];
							for (const U of E.args) {
								const G = yield* f.visit(f, U, L);
								w.push(G);
							}
							return w;
						}).call(this);
						v.v.bindThis != null ? {bindThis: h} = v.v : h = v;
						const m = u.getFunc(v.t, u.makeOperatorFuncName("()"), T.map((w) => w.t))(u, v, h, ...T);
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
							const { member: v } = E;
							return h = yield* u.getFunc(h.t, u.makeOperatorFuncName("->"), [])(u, h), u.getMember(h, v);
						} else {
							const v = yield* f.visit(f, {
								type: "IdentifierExpression",
								Identifier: E.member
							}, L);
							return h = yield* u.getFunc(h.t, u.makeOperatorFuncName("->"), [v.t])(u, h), u.getMember(h, v);
						}
					},
					*PostfixExpression_PostIncrement(f, E, L) {
						({rt: u} = f);
						const h = yield* f.visit(f, E.Expression, L), v = u.getFunc(h.t, u.makeOperatorFuncName("++"), ["dummy"])(u, h, {
							t: "dummy",
							v: null
						});
						return i(v) ? yield* v : v;
					},
					*PostfixExpression_PostDecrement(f, E, L) {
						({rt: u} = f);
						const h = yield* f.visit(f, E.Expression, L), v = u.getFunc(h.t, u.makeOperatorFuncName("--"), ["dummy"])(u, h, {
							t: "dummy",
							v: null
						});
						return i(v) ? yield* v : v;
					},
					*UnaryExpression_PreIncrement(f, E, L) {
						({rt: u} = f);
						const h = yield* f.visit(f, E.Expression, L), v = u.getFunc(h.t, u.makeOperatorFuncName("++"), [])(u, h);
						return i(v) ? yield* v : v;
					},
					*UnaryExpression_PreDecrement(f, E, L) {
						({rt: u} = f);
						const h = yield* f.visit(f, E.Expression, L), v = u.getFunc(h.t, u.makeOperatorFuncName("--"), [])(u, h);
						return i(v) ? yield* v : v;
					},
					*UnaryExpression(f, E, L) {
						({rt: u} = f);
						const h = yield* f.visit(f, E.Expression, L), v = u.getFunc(h.t, u.makeOperatorFuncName(E.op), [])(u, h);
						return i(v) ? yield* v : v;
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
						const h = yield* f.visit(f, E.Expression, L), v = yield* f.visit(f, E.TypeName, L);
						return u.cast(v, h);
					},
					TypeName(f, E, L) {
						({rt: u} = f);
						const h = [];
						for (const v of E.base) v !== "const" && h.push(v);
						return u.simpleType(h);
					},
					*BinOpExpression(f, E, L) {
						({rt: u} = f);
						const { op: h } = E;
						if (h === "&&") return E.type = "LogicalANDExpression", yield* f.visit(f, E, L);
						if (h === "||") return E.type = "LogicalORExpression", yield* f.visit(f, E, L);
						{
							const v = yield* f.visit(f, E.left, L), T = yield* f.visit(f, E.right, L), m = u.getFunc(v.t, u.makeOperatorFuncName(h), [T.t])(u, v, T);
							return i(m) ? yield* m : m;
						}
					},
					*LogicalANDExpression(f, E, L) {
						let h;
						({rt: u} = f);
						const v = yield* f.visit(f, E.left, L);
						if ("&&" in u.types[u.getTypeSignature(v.t)]) {
							h = yield* f.visit(f, E.right, L);
							const T = u.getFunc(v.t, u.makeOperatorFuncName("&&"), [h.t])(u, v, h);
							return i(T) ? yield* T : T;
						} else return u.cast(u.boolTypeLiteral, v).v ? yield* f.visit(f, E.right, L) : v;
					},
					*LogicalORExpression(f, E, L) {
						let h;
						({rt: u} = f);
						const v = yield* f.visit(f, E.left, L);
						if ("||" in u.types[u.getTypeSignature(v.t)]) {
							h = yield* f.visit(f, E.right, L);
							const T = u.getFunc(v.t, u.makeOperatorFuncName("||"), [h.t])(u, v, h);
							return i(T) ? yield* T : T;
						} else return u.cast(u.boolTypeLiteral, v).v ? v : yield* f.visit(f, E.right, L);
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
								let h = -1, v = 1;
								for (const w of E.value) {
									const U = w.charCodeAt(0);
									h < U && (h = U), v > U && (v = U);
								}
								const { limits: T } = u.config, m = h <= T.char.max && v >= T.char.min ? "char" : "wchar_t";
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
					const v = this.currentNode;
					if (this.currentNode = f, f.type in this.visitors) {
						const T = this.visitors[f.type];
						if (t(T)) {
							const m = T(u, f, E);
							m != null ? F(m) ? L = yield* m : L = yield m : L = yield null;
						} else yield L = T(u, f, E);
					} else L = this.visitors.unknown(u, f, E);
					this.currentNode = v;
				} else this.currentNode = f, this.rt.raiseException("untyped syntax structure");
				return L;
			}
			*run(u, f, E) {
				return this.rt.interp = this, this.source = f, yield* this.visit(this, u, E);
			}
			*arrayInit(u, f, E, L) {
				if (u.length > 0) {
					let h;
					const v = u[0];
					if (f) if (f.type === "Initializer_array" && f.Initializers != null && v >= f.Initializers.length) if (f.Initializers.length === 0) {
						const T = new Array(v);
						let m = 0;
						for (; m < v;) T[m] = {
							type: "Initializer_expr",
							shorthand: this.rt.defaultValue(E)
						}, m++;
						f.Initializers = T;
					} else if (f.Initializers.length === 1 && this.rt.isIntegerType(E)) if (h = this.rt.cast(E, yield* this.visit(this, f.Initializers[0].Expression, L)), h.v === -1 || h.v === 0) {
						const T = new Array(v);
						let m = 0;
						for (; m < v;) T[m] = {
							type: "Initializer_expr",
							shorthand: this.rt.val(E, h.v)
						}, m++;
						f.Initializers = T;
					} else {
						const T = new Array(v);
						T[0] = this.rt.val(E, -1);
						let m = 1;
						for (; m < v;) T[m] = {
							type: "Initializer_expr",
							shorthand: this.rt.defaultValue(E)
						}, m++;
						f.Initializers = T;
					}
					else {
						const T = new Array(v);
						let m = 0;
						for (; m < f.Initializers.length;) {
							const w = f.Initializers[m];
							let U;
							"shorthand" in w ? U = w : w.type === "Initializer_expr" ? U = {
								type: "Initializer_expr",
								shorthand: yield* this.visit(this, w.Expression, L)
							} : w.type === "Initializer_array" ? U = {
								type: "Initializer_expr",
								shorthand: yield* this.arrayInit(u.slice(1), w, E, L)
							} : this.rt.raiseException("Not implemented initializer type: " + w.type), T[m] = U, m++;
						}
						for (m = f.Initializers.length; m < v;) T[m] = {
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
					} else this.rt.raiseException("dimensions do not agree, " + v + " != " + f.Initializers.length, L.node);
					{
						const T = [], m = this.rt.val(this.arrayType(u, E), this.rt.makeArrayPointerValue(T, 0), !0);
						let w = 0;
						for (; w < v;) f && w < f.Initializers.length ? T[w] = yield* this.arrayInit(u.slice(1), f.Initializers[w], E, L) : T[w] = yield* this.arrayInit(u.slice(1), null, E, L), w++;
						return m;
					}
				} else {
					f && f.type !== "Initializer_expr" && this.rt.raiseException("dimensions do not agree, too few initializers", L.node);
					let h;
					f ? "shorthand" in f ? h = f.shorthand : h = yield* this.visit(this, f.Expression, L) : h = this.rt.defaultValue(E);
					const v = this.rt.cast(this.arrayType(u, E), h);
					return v.left = !0, v;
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
							var t = r[i][1];
							switch (r[i][0]) {
								case 0:
									p.type = "PostfixExpression_ArrayAccess", p.index = t;
									break;
								case 1:
									p.type = "PostfixExpression_MethodInvocation", p.args = t;
									break;
								case 2:
									p.type = "PostfixExpression_MemberAccess", p.member = t;
									break;
								case 3:
									p.type = "PostfixExpression_MemberPointerAccess", p.member = t;
									break;
								case 4:
									p.type = "PostfixExpression_PostIncrement";
									break;
								case 5: p.type = "PostfixExpression_PostDecrement";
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
					for (var i = e ? "global" : null, t = 0; t < r.length; t++) i = addPositionInfo({
						type: "ScopedIdentifier",
						scope: i,
						Identifier: r[t]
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
					function t(F) {
						var l = 1;
						for (F.sort(function(u, f) {
							return u.description < f.description ? -1 : u.description > f.description ? 1 : 0;
						}); l < F.length;) F[l - 1] === F[l] ? F.splice(l, 1) : l++;
					}
					function $(F, l) {
						function u(v) {
							function T(m) {
								return m.charCodeAt(0).toString(16).toUpperCase();
							}
							return v.replace(/\\/g, "\\\\").replace(/"/g, "\\\"").replace(/\x08/g, "\\b").replace(/\t/g, "\\t").replace(/\n/g, "\\n").replace(/\f/g, "\\f").replace(/\r/g, "\\r").replace(/[\x00-\x07\x0B\x0E\x0F]/g, function(m) {
								return "\\x0" + T(m);
							}).replace(/[\x10-\x1F\x80-\xFF]/g, function(m) {
								return "\\x" + T(m);
							}).replace(/[\u0100-\u0FFF]/g, function(m) {
								return "\\u0" + T(m);
							}).replace(/[\u1000-\uFFFF]/g, function(m) {
								return "\\u" + T(m);
							});
						}
						for (var f = new Array(F.length), E, L, h = 0; h < F.length; h++) f[h] = F[h].description;
						return E = F.length > 1 ? f.slice(0, -1).join(", ") + " or " + f[F.length - 1] : f[0], L = l ? "\"" + u(l) + "\"" : "end of input", "Expected " + E + " but " + L + " found.";
					}
					return r !== null && t(r), new peg$SyntaxError(e !== null ? e : $(r, p), r, p, i);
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
					var e = peg$currPos, r = peg$parseNAMESPACE(), p, i, t, $;
					if (r !== peg$FAILED) if (p = peg$parseIdentifier(), p !== peg$FAILED) if (i = peg$parseLWING(), i !== peg$FAILED) {
						if (t = [], $ = peg$parseExternalDeclaration(), $ !== peg$FAILED) for (; $ !== peg$FAILED;) t.push($), $ = peg$parseExternalDeclaration();
						else t = peg$FAILED;
						t !== peg$FAILED ? ($ = peg$parseRWING(), $ !== peg$FAILED ? (peg$savedPos = e, r = peg$c1(p, t), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					else peg$currPos = e, e = peg$FAILED;
					else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseUsingDirective() {
					var e = peg$currPos, r = peg$parseUSING(), p, i, t;
					return r !== peg$FAILED ? (p = peg$parseNAMESPACE(), p !== peg$FAILED ? (i = peg$parseScopedIdentifier(), i !== peg$FAILED ? (t = peg$parseSEMI(), t !== peg$FAILED ? (peg$savedPos = e, r = peg$c2(i), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseUsingDeclaration() {
					var e = peg$currPos, r = peg$parseUSING(), p, i, t, $;
					return r !== peg$FAILED ? (p = peg$parseScopedIdentifier(), p !== peg$FAILED ? (i = peg$parseSCOPEOP(), i !== peg$FAILED ? (t = peg$parseIdentifier(), t !== peg$FAILED ? ($ = peg$parseSEMI(), $ !== peg$FAILED ? (peg$savedPos = e, r = peg$c3(p, t), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseNamespaceAliasDefinition() {
					var e = peg$currPos, r = peg$parseNAMESPACE(), p, i, t, $;
					return r !== peg$FAILED ? (p = peg$parseIdentifier(), p !== peg$FAILED ? (i = peg$parseEQU(), i !== peg$FAILED ? (t = peg$parseScopedIdentifier(), t !== peg$FAILED ? ($ = peg$parseSEMI(), $ !== peg$FAILED ? (peg$savedPos = e, r = peg$c4(p, t), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseTypedefDeclaration() {
					var e = peg$currPos, r = peg$parseTYPEDEF(), p, i, t, $, F, l;
					if (r !== peg$FAILED) if (p = peg$parseDeclarationSpecifiers(), p !== peg$FAILED) if (i = peg$parseDeclarator(), i !== peg$FAILED) {
						for (t = [], $ = peg$currPos, F = peg$parseCOMMA(), F !== peg$FAILED ? (l = peg$parseDeclarator(), l !== peg$FAILED ? (peg$savedPos = $, F = peg$c5(l, i), $ = F) : (peg$currPos = $, $ = peg$FAILED)) : (peg$currPos = $, $ = peg$FAILED); $ !== peg$FAILED;) t.push($), $ = peg$currPos, F = peg$parseCOMMA(), F !== peg$FAILED ? (l = peg$parseDeclarator(), l !== peg$FAILED ? (peg$savedPos = $, F = peg$c5(l, i), $ = F) : (peg$currPos = $, $ = peg$FAILED)) : (peg$currPos = $, $ = peg$FAILED);
						t !== peg$FAILED ? ($ = peg$parseSEMI(), $ !== peg$FAILED ? (peg$savedPos = e, r = peg$c6(p, i, t), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					else peg$currPos = e, e = peg$FAILED;
					else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseFunctionDefinition() {
					var e = peg$currPos, r = peg$parseDeclarationSpecifiers(), p, i, t, $;
					return r !== peg$FAILED ? (p = peg$parseSTAR(), p === peg$FAILED && (p = null), p !== peg$FAILED ? (i = peg$parseFunctionDirectDeclarator(), i !== peg$FAILED ? (t = peg$currPos, $ = peg$parseSEMI(), $ !== peg$FAILED && (peg$savedPos = t, $ = peg$c7(r, p, i)), t = $, t === peg$FAILED && (t = peg$parseCompoundStatement()), t !== peg$FAILED ? (peg$savedPos = e, r = peg$c8(r, p, i, t), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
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
					var e = peg$currPos, r = peg$parseIF(), p, i, t, $, F, l, u;
					return r !== peg$FAILED ? (p = peg$parseLPAR(), p !== peg$FAILED ? (i = peg$parseExpression(), i !== peg$FAILED ? (t = peg$parseRPAR(), t !== peg$FAILED ? ($ = peg$parseStatement(), $ !== peg$FAILED ? (F = peg$currPos, l = peg$parseELSE(), l !== peg$FAILED ? (u = peg$parseStatement(), u !== peg$FAILED ? (l = [l, u], F = l) : (peg$currPos = F, F = peg$FAILED)) : (peg$currPos = F, F = peg$FAILED), F === peg$FAILED && (F = null), F !== peg$FAILED ? (peg$savedPos = e, r = peg$c14(i, $, F), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e === peg$FAILED && (e = peg$currPos, r = peg$parseSWITCH(), r !== peg$FAILED ? (p = peg$parseLPAR(), p !== peg$FAILED ? (i = peg$parseExpression(), i !== peg$FAILED ? (t = peg$parseRPAR(), t !== peg$FAILED ? ($ = peg$parseStatement(), $ !== peg$FAILED ? (peg$savedPos = e, r = peg$c15(i, $), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)), e;
				}
				function peg$parseIterationStatement() {
					var e = peg$currPos, r = peg$parseWHILE(), p, i, t, $, F, l, u;
					return r !== peg$FAILED ? (p = peg$parseLPAR(), p !== peg$FAILED ? (i = peg$parseExpression(), i !== peg$FAILED ? (t = peg$parseRPAR(), t !== peg$FAILED ? ($ = peg$parseStatement(), $ !== peg$FAILED ? (peg$savedPos = e, r = peg$c16(i, $), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e === peg$FAILED && (e = peg$currPos, r = peg$parseDO(), r !== peg$FAILED ? (p = peg$parseStatement(), p !== peg$FAILED ? (i = peg$parseWHILE(), i !== peg$FAILED ? (t = peg$parseLPAR(), t !== peg$FAILED ? ($ = peg$parseExpression(), $ !== peg$FAILED ? (F = peg$parseRPAR(), F !== peg$FAILED ? (l = peg$parseSEMI(), l !== peg$FAILED ? (peg$savedPos = e, r = peg$c17(p, $), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e === peg$FAILED && (e = peg$currPos, r = peg$parseFOR(), r !== peg$FAILED ? (p = peg$parseLPAR(), p !== peg$FAILED ? (i = peg$parseDeclaration(), i === peg$FAILED && (i = peg$parseExpressionStatement()), i === peg$FAILED && (i = null), i !== peg$FAILED ? (t = peg$parseExpression(), t === peg$FAILED && (t = null), t !== peg$FAILED ? ($ = peg$parseSEMI(), $ !== peg$FAILED ? (F = peg$parseExpression(), F === peg$FAILED && (F = null), F !== peg$FAILED ? (l = peg$parseRPAR(), l !== peg$FAILED ? (u = peg$parseStatement(), u !== peg$FAILED ? (peg$savedPos = e, r = peg$c18(i, t, F, u), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED))), e;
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
					var e = peg$currPos, r = peg$currPos, p = [], i = peg$parseStorageClassSpecifier(), t, $;
					for (i === peg$FAILED && (i = peg$parseTypeQualifier(), i === peg$FAILED && (i = peg$parseFunctionSpecifier())); i !== peg$FAILED;) p.push(i), i = peg$parseStorageClassSpecifier(), i === peg$FAILED && (i = peg$parseTypeQualifier(), i === peg$FAILED && (i = peg$parseFunctionSpecifier()));
					if (p !== peg$FAILED) if (i = peg$parseIdentifier(), i !== peg$FAILED) {
						for (t = [], $ = peg$parseStorageClassSpecifier(), $ === peg$FAILED && ($ = peg$parseTypeQualifier(), $ === peg$FAILED && ($ = peg$parseFunctionSpecifier())); $ !== peg$FAILED;) t.push($), $ = peg$parseStorageClassSpecifier(), $ === peg$FAILED && ($ = peg$parseTypeQualifier(), $ === peg$FAILED && ($ = peg$parseFunctionSpecifier()));
						t !== peg$FAILED ? (peg$savedPos = r, p = peg$c24(p, i, t), r = p) : (peg$currPos = r, r = peg$FAILED);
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
					var e = peg$currPos, r = peg$parseInitDeclarator(), p, i, t, $;
					if (r !== peg$FAILED) {
						for (p = [], i = peg$currPos, t = peg$parseCOMMA(), t !== peg$FAILED ? ($ = peg$parseInitDeclarator(), $ !== peg$FAILED ? (peg$savedPos = i, t = peg$c28(r, $), i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, t = peg$parseCOMMA(), t !== peg$FAILED ? ($ = peg$parseInitDeclarator(), $ !== peg$FAILED ? (peg$savedPos = i, t = peg$c28(r, $), i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c29(r, p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseInitDeclarator() {
					var e = peg$currPos, r = peg$parseDeclarator(), p, i, t;
					return r !== peg$FAILED ? (p = peg$currPos, i = peg$parseEQU(), i !== peg$FAILED ? (t = peg$parseInitializer(), t !== peg$FAILED ? (peg$savedPos = p, i = peg$c28(r, t), p = i) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED), p === peg$FAILED && (p = null), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c30(r, p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseStorageClassSpecifier() {
					var e = peg$currPos, r = peg$parseEXTERN(), p, i, t, $, F, l, u;
					if (r === peg$FAILED && (r = peg$parseSTATIC(), r === peg$FAILED && (r = peg$parseAUTO(), r === peg$FAILED && (r = peg$parseREGISTER(), r === peg$FAILED)))) if (r = peg$currPos, p = peg$parseATTRIBUTE(), p !== peg$FAILED) if (i = peg$parseLPAR(), i !== peg$FAILED) if (t = peg$parseLPAR(), t !== peg$FAILED) {
						for ($ = [], F = peg$currPos, l = peg$currPos, peg$silentFails++, u = peg$parseRPAR(), peg$silentFails--, u === peg$FAILED ? l = void 0 : (peg$currPos = l, l = peg$FAILED), l !== peg$FAILED ? (u = peg$parse_(), u !== peg$FAILED ? (l = [l, u], F = l) : (peg$currPos = F, F = peg$FAILED)) : (peg$currPos = F, F = peg$FAILED); F !== peg$FAILED;) $.push(F), F = peg$currPos, l = peg$currPos, peg$silentFails++, u = peg$parseRPAR(), peg$silentFails--, u === peg$FAILED ? l = void 0 : (peg$currPos = l, l = peg$FAILED), l !== peg$FAILED ? (u = peg$parse_(), u !== peg$FAILED ? (l = [l, u], F = l) : (peg$currPos = F, F = peg$FAILED)) : (peg$currPos = F, F = peg$FAILED);
						$ !== peg$FAILED ? (F = peg$parseRPAR(), F !== peg$FAILED ? (l = peg$parseRPAR(), l !== peg$FAILED ? (p = [
							p,
							i,
							t,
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
					var e = peg$currPos, r = peg$parseStructOrUnion(), p, i, t, $, F;
					if (r !== peg$FAILED) {
						if (p = peg$currPos, i = peg$parseIdentifier(), i === peg$FAILED && (i = null), i !== peg$FAILED) if (t = peg$parseLWING(), t !== peg$FAILED) {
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
					for (var e = peg$currPos, r = [], p = peg$parseTypeQualifier(), i, t; p !== peg$FAILED;) r.push(p), p = peg$parseTypeQualifier();
					if (r !== peg$FAILED) if (p = peg$parseIdentifier(), p !== peg$FAILED) {
						for (i = [], t = peg$parseTypeQualifier(); t !== peg$FAILED;) i.push(t), t = peg$parseTypeQualifier();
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
					var e = peg$currPos, r = peg$parseStructDeclarator(), p, i, t, $;
					if (r !== peg$FAILED) {
						for (p = [], i = peg$currPos, t = peg$parseCOMMA(), t !== peg$FAILED ? ($ = peg$parseStructDeclarator(), $ !== peg$FAILED ? (t = [t, $], i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, t = peg$parseCOMMA(), t !== peg$FAILED ? ($ = peg$parseStructDeclarator(), $ !== peg$FAILED ? (t = [t, $], i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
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
					var e = peg$currPos, r = peg$parseENUM(), p, i, t, $, F, l;
					return r !== peg$FAILED ? (p = peg$currPos, i = peg$parseIdentifier(), i === peg$FAILED && (i = null), i !== peg$FAILED ? (t = peg$parseLWING(), t !== peg$FAILED ? ($ = peg$parseEnumeratorList(), $ !== peg$FAILED ? (F = peg$parseCOMMA(), F === peg$FAILED && (F = null), F !== peg$FAILED ? (l = peg$parseRWING(), l !== peg$FAILED ? (i = [
						i,
						t,
						$,
						F,
						l
					], p = i) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED), p === peg$FAILED && (p = peg$parseIdentifier()), p !== peg$FAILED ? (r = [r, p], e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseEnumeratorList() {
					var e = peg$currPos, r = peg$parseEnumerator(), p, i, t, $;
					if (r !== peg$FAILED) {
						for (p = [], i = peg$currPos, t = peg$parseCOMMA(), t !== peg$FAILED ? ($ = peg$parseEnumerator(), $ !== peg$FAILED ? (t = [t, $], i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, t = peg$parseCOMMA(), t !== peg$FAILED ? ($ = peg$parseEnumerator(), $ !== peg$FAILED ? (t = [t, $], i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						p !== peg$FAILED ? (r = [r, p], e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseEnumerator() {
					var e = peg$currPos, r = peg$parseEnumerationConstant(), p, i, t;
					return r !== peg$FAILED ? (p = peg$currPos, i = peg$parseEQU(), i !== peg$FAILED ? (t = peg$parseConditionalExpression(), t !== peg$FAILED ? (i = [i, t], p = i) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED), p === peg$FAILED && (p = null), p !== peg$FAILED ? (r = [r, p], e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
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
					var e = peg$currPos, r = peg$currPos, p = peg$parseIdentifier(), i, t, $;
					return p !== peg$FAILED && (peg$savedPos = r, p = peg$c32(p)), r = p, r === peg$FAILED && (r = peg$currPos, p = peg$parseLPAR(), p !== peg$FAILED ? (i = peg$parseDeclarator(), i !== peg$FAILED ? (t = peg$parseRPAR(), t !== peg$FAILED ? (peg$savedPos = r, p = peg$c26(i), r = p) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED)), r !== peg$FAILED ? (p = peg$currPos, i = peg$parseLPAR(), i !== peg$FAILED ? (t = peg$parseParameterTypeList(), t !== peg$FAILED ? ($ = peg$parseRPAR(), $ !== peg$FAILED ? (peg$savedPos = p, i = peg$c33(t), p = i) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c34(r, p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseDeclarator() {
					var e = peg$currPos, r = peg$parsePointer(), p;
					return r === peg$FAILED && (r = null), r !== peg$FAILED ? (p = peg$parseDirectDeclarator(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c35(r, p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseDirectDeclarator() {
					var e = peg$currPos, r = peg$currPos, p = peg$parseIdentifier(), i, t, $, F, l, u;
					if (p !== peg$FAILED && (peg$savedPos = r, p = peg$c32(p)), r = p, r === peg$FAILED && (r = peg$currPos, p = peg$parseLPAR(), p !== peg$FAILED ? (i = peg$parseDeclarator(), i !== peg$FAILED ? (t = peg$parseRPAR(), t !== peg$FAILED ? (peg$savedPos = r, p = peg$c26(i), r = p) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED)), r !== peg$FAILED) {
						if (p = [], i = peg$currPos, t = peg$parseLBRK(), t !== peg$FAILED) {
							for ($ = [], F = peg$parseTypeQualifier(); F !== peg$FAILED;) $.push(F), F = peg$parseTypeQualifier();
							$ !== peg$FAILED ? (F = peg$parseAssignmentExpression(), F === peg$FAILED && (F = null), F !== peg$FAILED ? (l = peg$parseRBRK(), l !== peg$FAILED ? (peg$savedPos = i, t = peg$c36($, F), i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						} else peg$currPos = i, i = peg$FAILED;
						if (i === peg$FAILED) {
							if (i = peg$currPos, t = peg$parseLBRK(), t !== peg$FAILED) if ($ = peg$parseSTATIC(), $ !== peg$FAILED) {
								for (F = [], l = peg$parseTypeQualifier(); l !== peg$FAILED;) F.push(l), l = peg$parseTypeQualifier();
								F !== peg$FAILED ? (l = peg$parseAssignmentExpression(), l !== peg$FAILED ? (u = peg$parseRBRK(), u !== peg$FAILED ? (peg$savedPos = i, t = peg$c37(F, l), i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
							} else peg$currPos = i, i = peg$FAILED;
							else peg$currPos = i, i = peg$FAILED;
							if (i === peg$FAILED) {
								if (i = peg$currPos, t = peg$parseLBRK(), t !== peg$FAILED) {
									if ($ = [], F = peg$parseTypeQualifier(), F !== peg$FAILED) for (; F !== peg$FAILED;) $.push(F), F = peg$parseTypeQualifier();
									else $ = peg$FAILED;
									$ !== peg$FAILED ? (F = peg$parseSTATIC(), F !== peg$FAILED ? (l = peg$parseAssignmentExpression(), l !== peg$FAILED ? (u = peg$parseRBRK(), u !== peg$FAILED ? (peg$savedPos = i, t = peg$c37($, l), i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
								} else peg$currPos = i, i = peg$FAILED;
								if (i === peg$FAILED) {
									if (i = peg$currPos, t = peg$parseLBRK(), t !== peg$FAILED) {
										for ($ = [], F = peg$parseTypeQualifier(); F !== peg$FAILED;) $.push(F), F = peg$parseTypeQualifier();
										$ !== peg$FAILED ? (F = peg$parseSTAR(), F !== peg$FAILED ? (l = peg$parseRBRK(), l !== peg$FAILED ? (peg$savedPos = i, t = peg$c38($), i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
									} else peg$currPos = i, i = peg$FAILED;
									i === peg$FAILED && (i = peg$currPos, t = peg$parseLPAR(), t !== peg$FAILED ? ($ = peg$parseParameterTypeList(), $ !== peg$FAILED ? (F = peg$parseRPAR(), F !== peg$FAILED ? (peg$savedPos = i, t = peg$c33($), i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED), i === peg$FAILED && (i = peg$currPos, t = peg$parseLPAR(), t !== peg$FAILED ? ($ = peg$parseIdentifierList(), $ === peg$FAILED && ($ = null), $ !== peg$FAILED ? (F = peg$parseRPAR(), F !== peg$FAILED ? (peg$savedPos = i, t = peg$c39($), i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)));
								}
							}
						}
						for (; i !== peg$FAILED;) {
							if (p.push(i), i = peg$currPos, t = peg$parseLBRK(), t !== peg$FAILED) {
								for ($ = [], F = peg$parseTypeQualifier(); F !== peg$FAILED;) $.push(F), F = peg$parseTypeQualifier();
								$ !== peg$FAILED ? (F = peg$parseAssignmentExpression(), F === peg$FAILED && (F = null), F !== peg$FAILED ? (l = peg$parseRBRK(), l !== peg$FAILED ? (peg$savedPos = i, t = peg$c36($, F), i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
							} else peg$currPos = i, i = peg$FAILED;
							if (i === peg$FAILED) {
								if (i = peg$currPos, t = peg$parseLBRK(), t !== peg$FAILED) if ($ = peg$parseSTATIC(), $ !== peg$FAILED) {
									for (F = [], l = peg$parseTypeQualifier(); l !== peg$FAILED;) F.push(l), l = peg$parseTypeQualifier();
									F !== peg$FAILED ? (l = peg$parseAssignmentExpression(), l !== peg$FAILED ? (u = peg$parseRBRK(), u !== peg$FAILED ? (peg$savedPos = i, t = peg$c37(F, l), i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
								} else peg$currPos = i, i = peg$FAILED;
								else peg$currPos = i, i = peg$FAILED;
								if (i === peg$FAILED) {
									if (i = peg$currPos, t = peg$parseLBRK(), t !== peg$FAILED) {
										if ($ = [], F = peg$parseTypeQualifier(), F !== peg$FAILED) for (; F !== peg$FAILED;) $.push(F), F = peg$parseTypeQualifier();
										else $ = peg$FAILED;
										$ !== peg$FAILED ? (F = peg$parseSTATIC(), F !== peg$FAILED ? (l = peg$parseAssignmentExpression(), l !== peg$FAILED ? (u = peg$parseRBRK(), u !== peg$FAILED ? (peg$savedPos = i, t = peg$c37($, l), i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
									} else peg$currPos = i, i = peg$FAILED;
									if (i === peg$FAILED) {
										if (i = peg$currPos, t = peg$parseLBRK(), t !== peg$FAILED) {
											for ($ = [], F = peg$parseTypeQualifier(); F !== peg$FAILED;) $.push(F), F = peg$parseTypeQualifier();
											$ !== peg$FAILED ? (F = peg$parseSTAR(), F !== peg$FAILED ? (l = peg$parseRBRK(), l !== peg$FAILED ? (peg$savedPos = i, t = peg$c38($), i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
										} else peg$currPos = i, i = peg$FAILED;
										i === peg$FAILED && (i = peg$currPos, t = peg$parseLPAR(), t !== peg$FAILED ? ($ = peg$parseParameterTypeList(), $ !== peg$FAILED ? (F = peg$parseRPAR(), F !== peg$FAILED ? (peg$savedPos = i, t = peg$c33($), i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED), i === peg$FAILED && (i = peg$currPos, t = peg$parseLPAR(), t !== peg$FAILED ? ($ = peg$parseIdentifierList(), $ === peg$FAILED && ($ = null), $ !== peg$FAILED ? (F = peg$parseRPAR(), F !== peg$FAILED ? (peg$savedPos = i, t = peg$c39($), i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)));
									}
								}
							}
						}
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c34(r, p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parsePointer() {
					var e = [], r = peg$currPos, p = peg$parseSTAR(), i, t;
					if (p !== peg$FAILED) {
						for (i = [], t = peg$parseTypeQualifier(); t !== peg$FAILED;) i.push(t), t = peg$parseTypeQualifier();
						i !== peg$FAILED ? (peg$savedPos = r, p = peg$c26(i), r = p) : (peg$currPos = r, r = peg$FAILED);
					} else peg$currPos = r, r = peg$FAILED;
					if (r !== peg$FAILED) for (; r !== peg$FAILED;) if (e.push(r), r = peg$currPos, p = peg$parseSTAR(), p !== peg$FAILED) {
						for (i = [], t = peg$parseTypeQualifier(); t !== peg$FAILED;) i.push(t), t = peg$parseTypeQualifier();
						i !== peg$FAILED ? (peg$savedPos = r, p = peg$c26(i), r = p) : (peg$currPos = r, r = peg$FAILED);
					} else peg$currPos = r, r = peg$FAILED;
					else e = peg$FAILED;
					return e;
				}
				function peg$parseParameterTypeList() {
					var e = peg$currPos, r = peg$parseParameterList(), p, i, t;
					return r !== peg$FAILED ? (p = peg$currPos, i = peg$parseCOMMA(), i !== peg$FAILED ? (t = peg$parseELLIPSIS(), t !== peg$FAILED ? (i = [i, t], p = i) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED), p === peg$FAILED && (p = null), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c40(r, p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseParameterList() {
					var e = peg$currPos, r = peg$parseParameterDeclaration(), p, i, t, $;
					if (r === peg$FAILED && (r = null), r !== peg$FAILED) {
						for (p = [], i = peg$currPos, t = peg$parseCOMMA(), t !== peg$FAILED ? ($ = peg$parseParameterDeclaration(), $ !== peg$FAILED ? (peg$savedPos = i, t = peg$c26($), i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, t = peg$parseCOMMA(), t !== peg$FAILED ? ($ = peg$parseParameterDeclaration(), $ !== peg$FAILED ? (peg$savedPos = i, t = peg$c26($), i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c41(r, p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseParameterDeclaration() {
					var e = peg$currPos, r = peg$parseDeclarationSpecifiers(), p;
					return r !== peg$FAILED ? (p = peg$parseInitDeclarator(), p === peg$FAILED && (p = peg$parseAbstractDeclarator()), p === peg$FAILED && (p = null), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c42(r, p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseIdentifierList() {
					var e = peg$currPos, r = peg$parseIdentifier(), p, i, t, $;
					if (r !== peg$FAILED) {
						for (p = [], i = peg$currPos, t = peg$parseCOMMA(), t !== peg$FAILED ? ($ = peg$parseIdentifier(), $ !== peg$FAILED ? (peg$savedPos = i, t = peg$c28(r, $), i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, t = peg$parseCOMMA(), t !== peg$FAILED ? ($ = peg$parseIdentifier(), $ !== peg$FAILED ? (peg$savedPos = i, t = peg$c28(r, $), i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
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
					var e = peg$currPos, r = peg$currPos, p = peg$parseLPAR(), i, t, $, F;
					if (p !== peg$FAILED ? (i = peg$parseAbstractDeclarator(), i !== peg$FAILED ? (t = peg$parseRPAR(), t !== peg$FAILED ? (p = [
						p,
						i,
						t
					], r = p) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED), r === peg$FAILED && (r = peg$currPos, p = peg$parseLBRK(), p !== peg$FAILED ? (i = peg$parseAssignmentExpression(), i === peg$FAILED && (i = peg$parseSTAR()), i === peg$FAILED && (i = null), i !== peg$FAILED ? (t = peg$parseRBRK(), t !== peg$FAILED ? (p = [
						p,
						i,
						t
					], r = p) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED), r === peg$FAILED && (r = peg$currPos, p = peg$parseLPAR(), p !== peg$FAILED ? (i = peg$parseParameterTypeList(), i === peg$FAILED && (i = null), i !== peg$FAILED ? (t = peg$parseRPAR(), t !== peg$FAILED ? (p = [
						p,
						i,
						t
					], r = p) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED))), r !== peg$FAILED) {
						for (p = [], i = peg$currPos, t = peg$parseLBRK(), t !== peg$FAILED ? ($ = peg$parseAssignmentExpression(), $ === peg$FAILED && ($ = peg$parseSTAR()), $ === peg$FAILED && ($ = null), $ !== peg$FAILED ? (F = peg$parseRBRK(), F !== peg$FAILED ? (t = [
							t,
							$,
							F
						], i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED), i === peg$FAILED && (i = peg$currPos, t = peg$parseLPAR(), t !== peg$FAILED ? ($ = peg$parseParameterTypeList(), $ === peg$FAILED && ($ = null), $ !== peg$FAILED ? (F = peg$parseRPAR(), F !== peg$FAILED ? (t = [
							t,
							$,
							F
						], i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)); i !== peg$FAILED;) p.push(i), i = peg$currPos, t = peg$parseLBRK(), t !== peg$FAILED ? ($ = peg$parseAssignmentExpression(), $ === peg$FAILED && ($ = peg$parseSTAR()), $ === peg$FAILED && ($ = null), $ !== peg$FAILED ? (F = peg$parseRBRK(), F !== peg$FAILED ? (t = [
							t,
							$,
							F
						], i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED), i === peg$FAILED && (i = peg$currPos, t = peg$parseLPAR(), t !== peg$FAILED ? ($ = peg$parseParameterTypeList(), $ === peg$FAILED && ($ = null), $ !== peg$FAILED ? (F = peg$parseRPAR(), F !== peg$FAILED ? (t = [
							t,
							$,
							F
						], i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED));
						p !== peg$FAILED ? (r = [r, p], e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseInitializer() {
					var e = peg$currPos, r = peg$parseAssignmentExpression(), p, i, t;
					return r !== peg$FAILED && (peg$savedPos = e, r = peg$c45(r)), e = r, e === peg$FAILED && (e = peg$currPos, r = peg$parseLWING(), r !== peg$FAILED ? (p = peg$parseInitializerList(), p !== peg$FAILED ? (i = peg$parseCOMMA(), i === peg$FAILED && (i = null), i !== peg$FAILED ? (t = peg$parseRWING(), t !== peg$FAILED ? (peg$savedPos = e, r = peg$c46(p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)), e;
				}
				function peg$parseInitializerList() {
					var e = peg$currPos, r = peg$parseInitializer(), p, i, t, $;
					if (r !== peg$FAILED) {
						for (p = [], i = peg$currPos, t = peg$parseCOMMA(), t !== peg$FAILED ? ($ = peg$parseInitializer(), $ !== peg$FAILED ? (peg$savedPos = i, t = peg$c26($), i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, t = peg$parseCOMMA(), t !== peg$FAILED ? ($ = peg$parseInitializer(), $ !== peg$FAILED ? (peg$savedPos = i, t = peg$c26($), i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c47(r, p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parsePrimaryExpression() {
					var e = peg$currPos, r = peg$parseIdentifier(), p, i;
					return r !== peg$FAILED && (peg$savedPos = e, r = peg$c48(r)), e = r, e === peg$FAILED && (e = peg$currPos, r = peg$parseConstant(), r !== peg$FAILED && (peg$savedPos = e, r = peg$c49(r)), e = r, e === peg$FAILED && (e = peg$currPos, r = peg$parseStringLiteral(), r !== peg$FAILED && (peg$savedPos = e, r = peg$c50(r)), e = r, e === peg$FAILED && (e = peg$currPos, r = peg$parseLPAR(), r !== peg$FAILED ? (p = peg$parseExpression(), p !== peg$FAILED ? (i = peg$parseRPAR(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c51(p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)))), e;
				}
				function peg$parsePostfixExpression() {
					var e = peg$currPos, r = peg$parsePrimaryExpression(), p, i, t, $, F;
					if (r !== peg$FAILED) {
						for (p = [], i = peg$currPos, t = peg$parseLBRK(), t !== peg$FAILED ? ($ = peg$parseExpression(), $ !== peg$FAILED ? (F = peg$parseRBRK(), F !== peg$FAILED ? (peg$savedPos = i, t = peg$c52(r, $), i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED), i === peg$FAILED && (i = peg$currPos, t = peg$parseLPAR(), t !== peg$FAILED ? ($ = peg$parseArgumentExpressionList(), $ === peg$FAILED && ($ = null), $ !== peg$FAILED ? (F = peg$parseRPAR(), F !== peg$FAILED ? (peg$savedPos = i, t = peg$c53(r, $), i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED), i === peg$FAILED && (i = peg$currPos, t = peg$parseDOT(), t !== peg$FAILED ? ($ = peg$parseIdentifier(), $ !== peg$FAILED ? (peg$savedPos = i, t = peg$c54(r, $), i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED), i === peg$FAILED && (i = peg$currPos, t = peg$parsePTR(), t !== peg$FAILED ? ($ = peg$parseIdentifier(), $ !== peg$FAILED ? (peg$savedPos = i, t = peg$c55(r, $), i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED), i === peg$FAILED && (i = peg$currPos, t = peg$parseINC(), t !== peg$FAILED && (peg$savedPos = i, t = peg$c56(r, t)), i = t, i === peg$FAILED && (i = peg$currPos, t = peg$parseDEC(), t !== peg$FAILED && (peg$savedPos = i, t = peg$c57(r, t)), i = t))))); i !== peg$FAILED;) p.push(i), i = peg$currPos, t = peg$parseLBRK(), t !== peg$FAILED ? ($ = peg$parseExpression(), $ !== peg$FAILED ? (F = peg$parseRBRK(), F !== peg$FAILED ? (peg$savedPos = i, t = peg$c52(r, $), i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED), i === peg$FAILED && (i = peg$currPos, t = peg$parseLPAR(), t !== peg$FAILED ? ($ = peg$parseArgumentExpressionList(), $ === peg$FAILED && ($ = null), $ !== peg$FAILED ? (F = peg$parseRPAR(), F !== peg$FAILED ? (peg$savedPos = i, t = peg$c53(r, $), i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED), i === peg$FAILED && (i = peg$currPos, t = peg$parseDOT(), t !== peg$FAILED ? ($ = peg$parseIdentifier(), $ !== peg$FAILED ? (peg$savedPos = i, t = peg$c54(r, $), i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED), i === peg$FAILED && (i = peg$currPos, t = peg$parsePTR(), t !== peg$FAILED ? ($ = peg$parseIdentifier(), $ !== peg$FAILED ? (peg$savedPos = i, t = peg$c55(r, $), i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED), i === peg$FAILED && (i = peg$currPos, t = peg$parseINC(), t !== peg$FAILED && (peg$savedPos = i, t = peg$c56(r, t)), i = t, i === peg$FAILED && (i = peg$currPos, t = peg$parseDEC(), t !== peg$FAILED && (peg$savedPos = i, t = peg$c57(r, t)), i = t)))));
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c58(r, p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseArgumentExpressionList() {
					var e = peg$currPos, r = peg$parseAssignmentExpression(), p, i, t, $;
					if (r !== peg$FAILED) {
						for (p = [], i = peg$currPos, t = peg$parseCOMMA(), t !== peg$FAILED ? ($ = peg$parseAssignmentExpression(), $ !== peg$FAILED ? (t = [t, $], i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, t = peg$parseCOMMA(), t !== peg$FAILED ? ($ = peg$parseAssignmentExpression(), $ !== peg$FAILED ? (t = [t, $], i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c59(r, p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseUnaryExpression() {
					var e = peg$parsePostfixExpression(), r, p, i, t, $;
					return e === peg$FAILED && (e = peg$currPos, r = peg$parseINC(), r !== peg$FAILED ? (p = peg$parseUnaryExpression(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c60(p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e === peg$FAILED && (e = peg$currPos, r = peg$parseDEC(), r !== peg$FAILED ? (p = peg$parseUnaryExpression(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c61(p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e === peg$FAILED && (e = peg$currPos, r = peg$parseUnaryOperator(), r !== peg$FAILED ? (p = peg$parseCastExpression(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c62(r, p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e === peg$FAILED && (e = peg$currPos, r = peg$parseSIZEOF(), r !== peg$FAILED ? (p = peg$currPos, i = peg$parseUnaryExpression(), i !== peg$FAILED && (peg$savedPos = p, i = peg$c63(i)), p = i, p === peg$FAILED && (p = peg$currPos, i = peg$parseLPAR(), i !== peg$FAILED ? (t = peg$parseTypeName(), t !== peg$FAILED ? ($ = peg$parseRPAR(), $ !== peg$FAILED ? (peg$savedPos = p, i = peg$c64(t), p = i) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED)), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c26(p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED))))), e;
				}
				function peg$parseUnaryOperator() {
					var e = peg$parseAND();
					return e === peg$FAILED && (e = peg$parseSTAR(), e === peg$FAILED && (e = peg$parsePLUS(), e === peg$FAILED && (e = peg$parseMINUS(), e === peg$FAILED && (e = peg$parseTILDA(), e === peg$FAILED && (e = peg$parseBANG()))))), e;
				}
				function peg$parseCastExpression() {
					var e = peg$parseUnaryExpression(), r, p, i, t;
					return e === peg$FAILED && (e = peg$currPos, r = peg$currPos, p = peg$parseLPAR(), p !== peg$FAILED ? (i = peg$parseTypeName(), i !== peg$FAILED ? (t = peg$parseRPAR(), t !== peg$FAILED ? (p = [
						p,
						i,
						t
					], r = p) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED), r !== peg$FAILED ? (p = peg$parseCastExpression(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c65(r, p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)), e;
				}
				function peg$parseMultiplicativeExpression() {
					var e = peg$currPos, r = peg$parseCastExpression(), p, i, t, $;
					if (r !== peg$FAILED) {
						for (p = [], i = peg$currPos, t = peg$parseSTAR(), t === peg$FAILED && (t = peg$parseDIV(), t === peg$FAILED && (t = peg$parseMOD())), t !== peg$FAILED ? ($ = peg$parseCastExpression(), $ !== peg$FAILED ? (t = [t, $], i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, t = peg$parseSTAR(), t === peg$FAILED && (t = peg$parseDIV(), t === peg$FAILED && (t = peg$parseMOD())), t !== peg$FAILED ? ($ = peg$parseCastExpression(), $ !== peg$FAILED ? (t = [t, $], i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c66(r, p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseAdditiveExpression() {
					var e = peg$currPos, r = peg$parseMultiplicativeExpression(), p, i, t, $;
					if (r !== peg$FAILED) {
						for (p = [], i = peg$currPos, t = peg$parsePLUS(), t === peg$FAILED && (t = peg$parseMINUS()), t !== peg$FAILED ? ($ = peg$parseMultiplicativeExpression(), $ !== peg$FAILED ? (t = [t, $], i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, t = peg$parsePLUS(), t === peg$FAILED && (t = peg$parseMINUS()), t !== peg$FAILED ? ($ = peg$parseMultiplicativeExpression(), $ !== peg$FAILED ? (t = [t, $], i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c66(r, p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseShiftExpression() {
					var e = peg$currPos, r = peg$parseAdditiveExpression(), p, i, t, $;
					if (r !== peg$FAILED) {
						for (p = [], i = peg$currPos, t = peg$parseLEFT(), t === peg$FAILED && (t = peg$parseRIGHT()), t !== peg$FAILED ? ($ = peg$parseAdditiveExpression(), $ !== peg$FAILED ? (t = [t, $], i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, t = peg$parseLEFT(), t === peg$FAILED && (t = peg$parseRIGHT()), t !== peg$FAILED ? ($ = peg$parseAdditiveExpression(), $ !== peg$FAILED ? (t = [t, $], i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c66(r, p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseRelationalExpression() {
					var e = peg$currPos, r = peg$parseShiftExpression(), p, i, t, $;
					if (r !== peg$FAILED) {
						for (p = [], i = peg$currPos, t = peg$parseLE(), t === peg$FAILED && (t = peg$parseGE(), t === peg$FAILED && (t = peg$parseLT(), t === peg$FAILED && (t = peg$parseGT()))), t !== peg$FAILED ? ($ = peg$parseShiftExpression(), $ !== peg$FAILED ? (t = [t, $], i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, t = peg$parseLE(), t === peg$FAILED && (t = peg$parseGE(), t === peg$FAILED && (t = peg$parseLT(), t === peg$FAILED && (t = peg$parseGT()))), t !== peg$FAILED ? ($ = peg$parseShiftExpression(), $ !== peg$FAILED ? (t = [t, $], i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c66(r, p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseEqualityExpression() {
					var e = peg$currPos, r = peg$parseRelationalExpression(), p, i, t, $;
					if (r !== peg$FAILED) {
						for (p = [], i = peg$currPos, t = peg$parseEQUEQU(), t === peg$FAILED && (t = peg$parseBANGEQU()), t !== peg$FAILED ? ($ = peg$parseRelationalExpression(), $ !== peg$FAILED ? (t = [t, $], i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, t = peg$parseEQUEQU(), t === peg$FAILED && (t = peg$parseBANGEQU()), t !== peg$FAILED ? ($ = peg$parseRelationalExpression(), $ !== peg$FAILED ? (t = [t, $], i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c66(r, p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseANDExpression() {
					var e = peg$currPos, r = peg$parseEqualityExpression(), p, i, t, $;
					if (r !== peg$FAILED) {
						for (p = [], i = peg$currPos, t = peg$parseAND(), t !== peg$FAILED ? ($ = peg$parseEqualityExpression(), $ !== peg$FAILED ? (t = [t, $], i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, t = peg$parseAND(), t !== peg$FAILED ? ($ = peg$parseEqualityExpression(), $ !== peg$FAILED ? (t = [t, $], i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c66(r, p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseExclusiveORExpression() {
					var e = peg$currPos, r = peg$parseANDExpression(), p, i, t, $;
					if (r !== peg$FAILED) {
						for (p = [], i = peg$currPos, t = peg$parseHAT(), t !== peg$FAILED ? ($ = peg$parseANDExpression(), $ !== peg$FAILED ? (t = [t, $], i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, t = peg$parseHAT(), t !== peg$FAILED ? ($ = peg$parseANDExpression(), $ !== peg$FAILED ? (t = [t, $], i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c66(r, p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseInclusiveORExpression() {
					var e = peg$currPos, r = peg$parseExclusiveORExpression(), p, i, t, $;
					if (r !== peg$FAILED) {
						for (p = [], i = peg$currPos, t = peg$parseOR(), t !== peg$FAILED ? ($ = peg$parseExclusiveORExpression(), $ !== peg$FAILED ? (t = [t, $], i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, t = peg$parseOR(), t !== peg$FAILED ? ($ = peg$parseExclusiveORExpression(), $ !== peg$FAILED ? (t = [t, $], i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c66(r, p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseLogicalANDExpression() {
					var e = peg$currPos, r = peg$parseInclusiveORExpression(), p, i, t, $;
					if (r !== peg$FAILED) {
						for (p = [], i = peg$currPos, t = peg$parseANDAND(), t !== peg$FAILED ? ($ = peg$parseInclusiveORExpression(), $ !== peg$FAILED ? (t = [t, $], i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, t = peg$parseANDAND(), t !== peg$FAILED ? ($ = peg$parseInclusiveORExpression(), $ !== peg$FAILED ? (t = [t, $], i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c66(r, p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseLogicalORExpression() {
					var e = peg$currPos, r = peg$parseLogicalANDExpression(), p, i, t, $;
					if (r !== peg$FAILED) {
						for (p = [], i = peg$currPos, t = peg$parseOROR(), t !== peg$FAILED ? ($ = peg$parseLogicalANDExpression(), $ !== peg$FAILED ? (t = [t, $], i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, t = peg$parseOROR(), t !== peg$FAILED ? ($ = peg$parseLogicalANDExpression(), $ !== peg$FAILED ? (t = [t, $], i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c66(r, p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseConditionalExpression() {
					var e = peg$currPos, r = peg$parseLogicalORExpression(), p, i, t, $, F, l;
					if (r !== peg$FAILED) {
						for (p = [], i = peg$currPos, t = peg$parseQUERY(), t !== peg$FAILED ? ($ = peg$parseExpression(), $ !== peg$FAILED ? (F = peg$parseCOLON(), F !== peg$FAILED ? (l = peg$parseLogicalORExpression(), l !== peg$FAILED ? (t = [
							t,
							$,
							F,
							l
						], i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, t = peg$parseQUERY(), t !== peg$FAILED ? ($ = peg$parseExpression(), $ !== peg$FAILED ? (F = peg$parseCOLON(), F !== peg$FAILED ? (l = peg$parseLogicalORExpression(), l !== peg$FAILED ? (t = [
							t,
							$,
							F,
							l
						], i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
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
					var e = peg$currPos, r = peg$parseAssignmentExpression(), p, i, t, $;
					if (r !== peg$FAILED) {
						for (p = [], i = peg$currPos, t = peg$parseCOMMA(), t !== peg$FAILED ? ($ = peg$parseAssignmentExpression(), $ !== peg$FAILED ? (t = [t, $], i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, t = peg$parseCOMMA(), t !== peg$FAILED ? ($ = peg$parseAssignmentExpression(), $ !== peg$FAILED ? (t = [t, $], i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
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
					var e = peg$currPos, r, p, i, t, $;
					if (input.substr(peg$currPos, 2) === peg$c72 ? (r = peg$c72, peg$currPos += 2) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c73)), r !== peg$FAILED) {
						for (p = [], i = peg$currPos, t = peg$currPos, peg$silentFails++, input.substr(peg$currPos, 2) === peg$c74 ? ($ = peg$c74, peg$currPos += 2) : ($ = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c75)), peg$silentFails--, $ === peg$FAILED ? t = void 0 : (peg$currPos = t, t = peg$FAILED), t !== peg$FAILED ? ($ = peg$parse_(), $ !== peg$FAILED ? (t = [t, $], i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, t = peg$currPos, peg$silentFails++, input.substr(peg$currPos, 2) === peg$c74 ? ($ = peg$c74, peg$currPos += 2) : ($ = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c75)), peg$silentFails--, $ === peg$FAILED ? t = void 0 : (peg$currPos = t, t = peg$FAILED), t !== peg$FAILED ? ($ = peg$parse_(), $ !== peg$FAILED ? (t = [t, $], i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						p !== peg$FAILED ? (input.substr(peg$currPos, 2) === peg$c74 ? (i = peg$c74, peg$currPos += 2) : (i = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c75)), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c76(p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseLineComment() {
					var e = peg$currPos, r, p, i, t, $;
					if (input.substr(peg$currPos, 2) === peg$c77 ? (r = peg$c77, peg$currPos += 2) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c78)), r !== peg$FAILED) {
						for (p = [], i = peg$currPos, t = peg$currPos, peg$silentFails++, input.charCodeAt(peg$currPos) === 10 ? ($ = peg$c79, peg$currPos++) : ($ = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c80)), peg$silentFails--, $ === peg$FAILED ? t = void 0 : (peg$currPos = t, t = peg$FAILED), t !== peg$FAILED ? ($ = peg$parse_(), $ !== peg$FAILED ? (t = [t, $], i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, t = peg$currPos, peg$silentFails++, input.charCodeAt(peg$currPos) === 10 ? ($ = peg$c79, peg$currPos++) : ($ = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c80)), peg$silentFails--, $ === peg$FAILED ? t = void 0 : (peg$currPos = t, t = peg$FAILED), t !== peg$FAILED ? ($ = peg$parse_(), $ !== peg$FAILED ? (t = [t, $], i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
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
					var e = peg$currPos, r = peg$parseSCOPEOP(), p, i, t, $;
					if (r === peg$FAILED && (r = null), r !== peg$FAILED) {
						for (p = [], i = peg$currPos, t = peg$parseIdentifier(), t !== peg$FAILED ? ($ = peg$parseSCOPEOP(), $ !== peg$FAILED ? (peg$savedPos = i, t = peg$c26(t), i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, t = peg$parseIdentifier(), t !== peg$FAILED ? ($ = peg$parseSCOPEOP(), $ !== peg$FAILED ? (peg$savedPos = i, t = peg$c26(t), i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						p !== peg$FAILED ? (i = peg$parseIdentifier(), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c169(r, p, i), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseIdentifier() {
					var e = peg$currPos, r = peg$currPos, p, i, t;
					if (peg$silentFails++, p = peg$parseKeyword(), peg$silentFails--, p === peg$FAILED ? r = void 0 : (peg$currPos = r, r = peg$FAILED), r !== peg$FAILED) if (p = peg$parseIdNondigit(), p !== peg$FAILED) {
						for (i = [], t = peg$parseIdChar(); t !== peg$FAILED;) i.push(t), t = peg$parseIdChar();
						i !== peg$FAILED ? (t = peg$parseSpacing(), t !== peg$FAILED ? (peg$savedPos = e, r = peg$c170(p, i), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED);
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
					var e = peg$currPos, r = peg$parseHexDigit(), p, i, t;
					return r !== peg$FAILED ? (p = peg$parseHexDigit(), p !== peg$FAILED ? (i = peg$parseHexDigit(), i !== peg$FAILED ? (t = peg$parseHexDigit(), t !== peg$FAILED ? (r = [
						r,
						p,
						i,
						t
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
					var e = peg$currPos, r = [], p, i, t;
					for (peg$c177.test(input.charAt(peg$currPos)) ? (p = input.charAt(peg$currPos), peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c178)); p !== peg$FAILED;) r.push(p), peg$c177.test(input.charAt(peg$currPos)) ? (p = input.charAt(peg$currPos), peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c178));
					if (r !== peg$FAILED) if (input.charCodeAt(peg$currPos) === 46 ? (p = peg$c221, peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c222)), p !== peg$FAILED) {
						if (i = [], peg$c177.test(input.charAt(peg$currPos)) ? (t = input.charAt(peg$currPos), peg$currPos++) : (t = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c178)), t !== peg$FAILED) for (; t !== peg$FAILED;) i.push(t), peg$c177.test(input.charAt(peg$currPos)) ? (t = input.charAt(peg$currPos), peg$currPos++) : (t = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c178));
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
					for (var e = peg$currPos, r = [], p = peg$parseHexDigit(), i, t; p !== peg$FAILED;) r.push(p), p = peg$parseHexDigit();
					if (r !== peg$FAILED) if (input.charCodeAt(peg$currPos) === 46 ? (p = peg$c221, peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c222)), p !== peg$FAILED) {
						if (i = [], t = peg$parseHexDigit(), t !== peg$FAILED) for (; t !== peg$FAILED;) i.push(t), t = peg$parseHexDigit();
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
					var e = peg$currPos, r, p, i, t;
					if (peg$c225.test(input.charAt(peg$currPos)) ? (r = input.charAt(peg$currPos), peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c226)), r !== peg$FAILED) if (peg$c227.test(input.charAt(peg$currPos)) ? (p = input.charAt(peg$currPos), peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c228)), p === peg$FAILED && (p = null), p !== peg$FAILED) {
						if (i = [], peg$c177.test(input.charAt(peg$currPos)) ? (t = input.charAt(peg$currPos), peg$currPos++) : (t = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c178)), t !== peg$FAILED) for (; t !== peg$FAILED;) i.push(t), peg$c177.test(input.charAt(peg$currPos)) ? (t = input.charAt(peg$currPos), peg$currPos++) : (t = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c178));
						else i = peg$FAILED;
						i !== peg$FAILED ? (peg$savedPos = e, r = peg$c229(r, p, i), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseBinaryExponent() {
					var e = peg$currPos, r, p, i, t;
					if (peg$c230.test(input.charAt(peg$currPos)) ? (r = input.charAt(peg$currPos), peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c231)), r !== peg$FAILED) if (peg$c227.test(input.charAt(peg$currPos)) ? (p = input.charAt(peg$currPos), peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c228)), p === peg$FAILED && (p = null), p !== peg$FAILED) {
						if (i = [], peg$c177.test(input.charAt(peg$currPos)) ? (t = input.charAt(peg$currPos), peg$currPos++) : (t = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c178)), t !== peg$FAILED) for (; t !== peg$FAILED;) i.push(t), peg$c177.test(input.charAt(peg$currPos)) ? (t = input.charAt(peg$currPos), peg$currPos++) : (t = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c178));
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
					var e = peg$currPos, r, p, i, t, $;
					if (input.charCodeAt(peg$currPos) === 76 ? (r = peg$c236, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c237)), r === peg$FAILED && (r = null), r !== peg$FAILED) if (input.charCodeAt(peg$currPos) === 39 ? (p = peg$c238, peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c239)), p !== peg$FAILED) {
						for (i = [], t = peg$parseChar(); t !== peg$FAILED;) i.push(t), t = peg$parseChar();
						i !== peg$FAILED ? (input.charCodeAt(peg$currPos) === 39 ? (t = peg$c238, peg$currPos++) : (t = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c239)), t !== peg$FAILED ? ($ = peg$parseSpacing(), $ !== peg$FAILED ? (peg$savedPos = e, r = peg$c240(i), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED);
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
					var e = peg$currPos, r, p, i, t;
					return input.charCodeAt(peg$currPos) === 92 ? (r = peg$c243, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c244)), r !== peg$FAILED ? (peg$c191.test(input.charAt(peg$currPos)) ? (p = input.charAt(peg$currPos), peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c192)), p !== peg$FAILED ? (peg$c191.test(input.charAt(peg$currPos)) ? (i = input.charAt(peg$currPos), peg$currPos++) : (i = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c192)), i === peg$FAILED && (i = null), i !== peg$FAILED ? (peg$c191.test(input.charAt(peg$currPos)) ? (t = input.charAt(peg$currPos), peg$currPos++) : (t = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c192)), t === peg$FAILED && (t = null), t !== peg$FAILED ? (peg$savedPos = e, r = peg$c248(r, p, i, t), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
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
					var e = peg$currPos, r, p, i, t, $, F, l;
					if (input.charCodeAt(peg$currPos) === 82 ? (r = peg$c259, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c260)), r !== peg$FAILED) {
						if (p = [], i = peg$currPos, peg$c261.test(input.charAt(peg$currPos)) ? (t = input.charAt(peg$currPos), peg$currPos++) : (t = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c262)), t !== peg$FAILED) {
							for ($ = [], F = peg$parseRawStringChar(); F !== peg$FAILED;) $.push(F), F = peg$parseRawStringChar();
							$ !== peg$FAILED ? (peg$c261.test(input.charAt(peg$currPos)) ? (F = input.charAt(peg$currPos), peg$currPos++) : (F = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c262)), F !== peg$FAILED ? (l = peg$parseSpacing(), l !== peg$FAILED ? (peg$savedPos = i, t = peg$c76($), i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						} else peg$currPos = i, i = peg$FAILED;
						if (i !== peg$FAILED) for (; i !== peg$FAILED;) if (p.push(i), i = peg$currPos, peg$c261.test(input.charAt(peg$currPos)) ? (t = input.charAt(peg$currPos), peg$currPos++) : (t = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c262)), t !== peg$FAILED) {
							for ($ = [], F = peg$parseRawStringChar(); F !== peg$FAILED;) $.push(F), F = peg$parseRawStringChar();
							$ !== peg$FAILED ? (peg$c261.test(input.charAt(peg$currPos)) ? (F = input.charAt(peg$currPos), peg$currPos++) : (F = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c262)), F !== peg$FAILED ? (l = peg$parseSpacing(), l !== peg$FAILED ? (peg$savedPos = i, t = peg$c76($), i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						} else peg$currPos = i, i = peg$FAILED;
						else p = peg$FAILED;
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c263(p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseEscapedStringLiteral() {
					var e = peg$currPos, r = [], p = peg$currPos, i, t, $, F;
					if (peg$c261.test(input.charAt(peg$currPos)) ? (i = input.charAt(peg$currPos), peg$currPos++) : (i = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c262)), i !== peg$FAILED) {
						for (t = [], $ = peg$parseStringChar(); $ !== peg$FAILED;) t.push($), $ = peg$parseStringChar();
						t !== peg$FAILED ? (peg$c261.test(input.charAt(peg$currPos)) ? ($ = input.charAt(peg$currPos), peg$currPos++) : ($ = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c262)), $ !== peg$FAILED ? (F = peg$parseSpacing(), F !== peg$FAILED ? (peg$savedPos = p, i = peg$c76(t), p = i) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED);
					} else peg$currPos = p, p = peg$FAILED;
					if (p !== peg$FAILED) for (; p !== peg$FAILED;) if (r.push(p), p = peg$currPos, peg$c261.test(input.charAt(peg$currPos)) ? (i = input.charAt(peg$currPos), peg$currPos++) : (i = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c262)), i !== peg$FAILED) {
						for (t = [], $ = peg$parseStringChar(); $ !== peg$FAILED;) t.push($), $ = peg$parseStringChar();
						t !== peg$FAILED ? (peg$c261.test(input.charAt(peg$currPos)) ? ($ = input.charAt(peg$currPos), peg$currPos++) : ($ = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c262)), $ !== peg$FAILED ? (F = peg$parseSpacing(), F !== peg$FAILED ? (peg$savedPos = p, i = peg$c76(t), p = i) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED);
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
					function t(F) {
						var l = 1;
						for (F.sort(function(u, f) {
							return u.description < f.description ? -1 : u.description > f.description ? 1 : 0;
						}); l < F.length;) F[l - 1] === F[l] ? F.splice(l, 1) : l++;
					}
					function $(F, l) {
						function u(v) {
							function T(m) {
								return m.charCodeAt(0).toString(16).toUpperCase();
							}
							return v.replace(/\\/g, "\\\\").replace(/"/g, "\\\"").replace(/\x08/g, "\\b").replace(/\t/g, "\\t").replace(/\n/g, "\\n").replace(/\f/g, "\\f").replace(/\r/g, "\\r").replace(/[\x00-\x07\x0B\x0E\x0F]/g, function(m) {
								return "\\x0" + T(m);
							}).replace(/[\x10-\x1F\x80-\xFF]/g, function(m) {
								return "\\x" + T(m);
							}).replace(/[\u0100-\u0FFF]/g, function(m) {
								return "\\u0" + T(m);
							}).replace(/[\u1000-\uFFFF]/g, function(m) {
								return "\\u" + T(m);
							});
						}
						for (var f = new Array(F.length), E, L, h = 0; h < F.length; h++) f[h] = F[h].description;
						return E = F.length > 1 ? f.slice(0, -1).join(", ") + " or " + f[F.length - 1] : f[0], L = l ? "\"" + u(l) + "\"" : "end of input", "Expected " + E + " but " + L + " found.";
					}
					return r !== null && t(r), new peg$SyntaxError(e !== null ? e : $(r, p), r, p, i);
				}
				function peg$parseTranslationUnit() {
					var e = peg$currPos, r = peg$parseSpacing(), p, i, t, $;
					if (r !== peg$FAILED) {
						if (p = [], i = peg$parsePreprocessor(), i === peg$FAILED && (i = peg$currPos, t = peg$parsePrepMacroText(), t !== peg$FAILED ? ($ = peg$parseSpacing(), $ !== peg$FAILED ? (peg$savedPos = i, t = peg$c0(t, $), i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)), i !== peg$FAILED) for (; i !== peg$FAILED;) p.push(i), i = peg$parsePreprocessor(), i === peg$FAILED && (i = peg$currPos, t = peg$parsePrepMacroText(), t !== peg$FAILED ? ($ = peg$parseSpacing(), $ !== peg$FAILED ? (peg$savedPos = i, t = peg$c0(t, $), i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED));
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
					var e = peg$currPos, r = peg$parseSHARP(), p, i, t;
					return r !== peg$FAILED ? (p = peg$parseDEFINE(), p !== peg$FAILED ? (i = peg$parseIdentifier(), i !== peg$FAILED ? (t = peg$parsePrepMacroText(), t === peg$FAILED && (t = null), t !== peg$FAILED ? (peg$savedPos = e, r = peg$c4(i, t), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parsePrepFunctionMacro() {
					var e = peg$currPos, r = peg$parseSHARP(), p, i, t, $;
					return r !== peg$FAILED ? (p = peg$parseDEFINE(), p !== peg$FAILED ? (i = peg$parseIdentifier(), i !== peg$FAILED ? (t = peg$parsePrepFunctionMacroArgs(), t !== peg$FAILED ? ($ = peg$parsePrepMacroText(), $ !== peg$FAILED ? (peg$savedPos = e, r = peg$c5(i, t, $), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parsePrepFunctionMacroArgs() {
					var e = peg$currPos, r = peg$parseLPAR(), p, i, t, $, F;
					if (r !== peg$FAILED) if (p = peg$parseIdentifier(), p !== peg$FAILED) {
						for (i = [], t = peg$currPos, $ = peg$parseCOMMA(), $ !== peg$FAILED ? (F = peg$parseIdentifier(), F !== peg$FAILED ? (peg$savedPos = t, $ = peg$c6(F), t = $) : (peg$currPos = t, t = peg$FAILED)) : (peg$currPos = t, t = peg$FAILED); t !== peg$FAILED;) i.push(t), t = peg$currPos, $ = peg$parseCOMMA(), $ !== peg$FAILED ? (F = peg$parseIdentifier(), F !== peg$FAILED ? (peg$savedPos = t, $ = peg$c6(F), t = $) : (peg$currPos = t, t = peg$FAILED)) : (peg$currPos = t, t = peg$FAILED);
						i !== peg$FAILED ? (t = peg$parseRPAR(), t !== peg$FAILED ? (peg$savedPos = e, r = peg$c7(p, i), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parsePrepFunctionMacroCallArgs() {
					var e = peg$currPos, r = peg$parseLPAR(), p, i, t, $, F;
					if (r !== peg$FAILED) if (p = peg$parsePrepMacroMacroCallText(), p !== peg$FAILED) {
						for (i = [], t = peg$currPos, $ = peg$parseCOMMA(), $ !== peg$FAILED ? (F = peg$parsePrepMacroMacroCallText(), F !== peg$FAILED ? (peg$savedPos = t, $ = peg$c6(F), t = $) : (peg$currPos = t, t = peg$FAILED)) : (peg$currPos = t, t = peg$FAILED); t !== peg$FAILED;) i.push(t), t = peg$currPos, $ = peg$parseCOMMA(), $ !== peg$FAILED ? (F = peg$parsePrepMacroMacroCallText(), F !== peg$FAILED ? (peg$savedPos = t, $ = peg$c6(F), t = $) : (peg$currPos = t, t = peg$FAILED)) : (peg$currPos = t, t = peg$FAILED);
						i !== peg$FAILED ? (t = peg$parseRPAR(), t !== peg$FAILED ? (peg$savedPos = e, r = peg$c7(p, i), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parsePrepMacroMacroCallText() {
					var e = peg$currPos, r = [], p = peg$currPos, i = peg$parseIdentifier(), t, $;
					if (i !== peg$FAILED ? (t = peg$parsePrepFunctionMacroCallArgs(), t !== peg$FAILED ? ($ = peg$parseInlineSpacing(), $ !== peg$FAILED ? (peg$savedPos = p, i = peg$c8(i, t, $), p = i) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED), p === peg$FAILED && (p = peg$parseIdentifier(), p === peg$FAILED && (p = peg$parseSeperatorArgs())), p !== peg$FAILED) for (; p !== peg$FAILED;) r.push(p), p = peg$currPos, i = peg$parseIdentifier(), i !== peg$FAILED ? (t = peg$parsePrepFunctionMacroCallArgs(), t !== peg$FAILED ? ($ = peg$parseInlineSpacing(), $ !== peg$FAILED ? (peg$savedPos = p, i = peg$c8(i, t, $), p = i) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED), p === peg$FAILED && (p = peg$parseIdentifier(), p === peg$FAILED && (p = peg$parseSeperatorArgs()));
					else r = peg$FAILED;
					return r !== peg$FAILED && (peg$savedPos = e, r = peg$c9(r)), e = r, e;
				}
				function peg$parsePrepMacroText() {
					var e = peg$currPos, r = [], p = peg$currPos, i = peg$parseIdentifier(), t, $;
					if (i !== peg$FAILED ? (t = peg$parsePrepFunctionMacroCallArgs(), t !== peg$FAILED ? ($ = peg$parseInlineSpacing(), $ !== peg$FAILED ? (peg$savedPos = p, i = peg$c8(i, t, $), p = i) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED), p === peg$FAILED && (p = peg$parseIdentifier(), p === peg$FAILED && (p = peg$parseSeperator())), p !== peg$FAILED) for (; p !== peg$FAILED;) r.push(p), p = peg$currPos, i = peg$parseIdentifier(), i !== peg$FAILED ? (t = peg$parsePrepFunctionMacroCallArgs(), t !== peg$FAILED ? ($ = peg$parseInlineSpacing(), $ !== peg$FAILED ? (peg$savedPos = p, i = peg$c8(i, t, $), p = i) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED), p === peg$FAILED && (p = peg$parseIdentifier(), p === peg$FAILED && (p = peg$parseSeperator()));
					else r = peg$FAILED;
					return r !== peg$FAILED && (peg$savedPos = e, r = peg$c9(r)), e = r, e;
				}
				function peg$parsePrepInclude() {
					var e = peg$parsePrepIncludeLib();
					return e === peg$FAILED && (e = peg$parsePrepIncludeLocal()), e;
				}
				function peg$parsePrepIncludeLib() {
					var e = peg$currPos, r = peg$parseSHARP(), p, i, t, $;
					return r !== peg$FAILED ? (p = peg$parseINCLUDE(), p !== peg$FAILED ? (i = peg$parseLT(), i !== peg$FAILED ? (t = peg$parseFilename(), t !== peg$FAILED ? ($ = peg$parseGT(), $ !== peg$FAILED ? (peg$savedPos = e, r = peg$c10(t), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parsePrepIncludeLocal() {
					var e = peg$currPos, r = peg$parseSHARP(), p, i, t, $;
					return r !== peg$FAILED ? (p = peg$parseINCLUDE(), p !== peg$FAILED ? (i = peg$parseQUO(), i !== peg$FAILED ? (t = peg$parseFilename(), t !== peg$FAILED ? ($ = peg$parseQUO(), $ !== peg$FAILED ? (peg$savedPos = e, r = peg$c11(t), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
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
					var e = peg$currPos, r, p, i, t, $;
					if (input.substr(peg$currPos, 2) === peg$c40 ? (r = peg$c40, peg$currPos += 2) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c41)), r !== peg$FAILED) {
						for (p = [], i = peg$currPos, t = peg$currPos, peg$silentFails++, input.substr(peg$currPos, 2) === peg$c42 ? ($ = peg$c42, peg$currPos += 2) : ($ = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c43)), peg$silentFails--, $ === peg$FAILED ? t = void 0 : (peg$currPos = t, t = peg$FAILED), t !== peg$FAILED ? ($ = peg$parse_(), $ !== peg$FAILED ? (t = [t, $], i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, t = peg$currPos, peg$silentFails++, input.substr(peg$currPos, 2) === peg$c42 ? ($ = peg$c42, peg$currPos += 2) : ($ = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c43)), peg$silentFails--, $ === peg$FAILED ? t = void 0 : (peg$currPos = t, t = peg$FAILED), t !== peg$FAILED ? ($ = peg$parse_(), $ !== peg$FAILED ? (t = [t, $], i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						p !== peg$FAILED ? (input.substr(peg$currPos, 2) === peg$c42 ? (i = peg$c42, peg$currPos += 2) : (i = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c43)), i !== peg$FAILED ? (peg$savedPos = e, r = peg$c44(p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseLineComment() {
					var e = peg$currPos, r, p, i, t, $;
					if (input.substr(peg$currPos, 2) === peg$c45 ? (r = peg$c45, peg$currPos += 2) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c46)), r !== peg$FAILED) {
						for (p = [], i = peg$currPos, t = peg$currPos, peg$silentFails++, input.charCodeAt(peg$currPos) === 10 ? ($ = peg$c47, peg$currPos++) : ($ = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c48)), peg$silentFails--, $ === peg$FAILED ? t = void 0 : (peg$currPos = t, t = peg$FAILED), t !== peg$FAILED ? ($ = peg$parse_(), $ !== peg$FAILED ? (t = [t, $], i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED); i !== peg$FAILED;) p.push(i), i = peg$currPos, t = peg$currPos, peg$silentFails++, input.charCodeAt(peg$currPos) === 10 ? ($ = peg$c47, peg$currPos++) : ($ = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c48)), peg$silentFails--, $ === peg$FAILED ? t = void 0 : (peg$currPos = t, t = peg$FAILED), t !== peg$FAILED ? ($ = peg$parse_(), $ !== peg$FAILED ? (t = [t, $], i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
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
					var e = peg$currPos, r = peg$currPos, p, i, t;
					if (peg$silentFails++, p = peg$parseKeyword(), peg$silentFails--, p === peg$FAILED ? r = void 0 : (peg$currPos = r, r = peg$FAILED), r !== peg$FAILED) if (p = peg$parseIdNondigit(), p !== peg$FAILED) {
						for (i = [], t = peg$parseIdChar(); t !== peg$FAILED;) i.push(t), t = peg$parseIdChar();
						i !== peg$FAILED ? (t = peg$parseInlineSpacing(), t !== peg$FAILED ? (peg$savedPos = e, r = peg$c135(p, i, t), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseSeperatorArgs() {
					var e = peg$currPos, r = peg$parseKeyword(), p, i, t;
					return r === peg$FAILED && (r = peg$currPos, p = peg$currPos, peg$silentFails++, i = peg$parseIdNondigit(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$currPos, peg$silentFails++, peg$c136.test(input.charAt(peg$currPos)) ? (t = input.charAt(peg$currPos), peg$currPos++) : (t = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c137)), peg$silentFails--, t === peg$FAILED ? i = void 0 : (peg$currPos = i, i = peg$FAILED), i !== peg$FAILED ? (t = peg$parse_(), t !== peg$FAILED ? (peg$savedPos = r, p = peg$c6(t), r = p) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED)), r !== peg$FAILED ? (p = peg$parseInlineSpacing(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c138(r, p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
				}
				function peg$parseSeperator() {
					var e = peg$currPos, r = peg$parseKeyword(), p, i, t;
					return r === peg$FAILED && (r = peg$parseConstant(), r === peg$FAILED && (r = peg$parseStringLiteral(), r === peg$FAILED && (r = peg$currPos, p = peg$currPos, peg$silentFails++, i = peg$parseIdNondigit(), peg$silentFails--, i === peg$FAILED ? p = void 0 : (peg$currPos = p, p = peg$FAILED), p !== peg$FAILED ? (i = peg$currPos, peg$silentFails++, peg$c139.test(input.charAt(peg$currPos)) ? (t = input.charAt(peg$currPos), peg$currPos++) : (t = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c140)), peg$silentFails--, t === peg$FAILED ? i = void 0 : (peg$currPos = i, i = peg$FAILED), i !== peg$FAILED ? (t = peg$parse_(), t !== peg$FAILED ? (peg$savedPos = r, p = peg$c6(t), r = p) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED)))), r !== peg$FAILED ? (p = peg$parseInlineSpacing(), p !== peg$FAILED ? (peg$savedPos = e, r = peg$c141(r, p), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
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
					var e = peg$currPos, r = peg$currPos, p = peg$parseHexDigit(), i, t, $, F, l, u, f;
					return p !== peg$FAILED ? (i = peg$parseHexDigit(), i !== peg$FAILED ? (t = peg$parseHexDigit(), t !== peg$FAILED ? ($ = peg$parseHexDigit(), $ !== peg$FAILED ? (F = peg$parseHexDigit(), F !== peg$FAILED ? (l = peg$parseHexDigit(), l !== peg$FAILED ? (u = peg$parseHexDigit(), u !== peg$FAILED ? (f = peg$parseHexDigit(), f !== peg$FAILED ? (p = [
						p,
						i,
						t,
						$,
						F,
						l,
						u,
						f
					], r = p) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED)) : (peg$currPos = r, r = peg$FAILED), r !== peg$FAILED && (peg$savedPos = e, r = peg$c155(r)), e = r, e;
				}
				function peg$parseHexQuad() {
					var e = peg$currPos, r = peg$currPos, p = peg$parseHexDigit(), i, t, $;
					return p !== peg$FAILED ? (i = peg$parseHexDigit(), i !== peg$FAILED ? (t = peg$parseHexDigit(), t !== peg$FAILED ? ($ = peg$parseHexDigit(), $ !== peg$FAILED ? (p = [
						p,
						i,
						t,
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
					var e = peg$currPos, r = [], p, i, t;
					for (peg$c148.test(input.charAt(peg$currPos)) ? (p = input.charAt(peg$currPos), peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c149)); p !== peg$FAILED;) r.push(p), peg$c148.test(input.charAt(peg$currPos)) ? (p = input.charAt(peg$currPos), peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c149));
					if (r !== peg$FAILED) if (input.charCodeAt(peg$currPos) === 46 ? (p = peg$c193, peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c194)), p !== peg$FAILED) {
						if (i = [], peg$c148.test(input.charAt(peg$currPos)) ? (t = input.charAt(peg$currPos), peg$currPos++) : (t = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c149)), t !== peg$FAILED) for (; t !== peg$FAILED;) i.push(t), peg$c148.test(input.charAt(peg$currPos)) ? (t = input.charAt(peg$currPos), peg$currPos++) : (t = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c149));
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
					for (var e = peg$currPos, r = [], p = peg$parseHexDigit(), i, t; p !== peg$FAILED;) r.push(p), p = peg$parseHexDigit();
					if (r !== peg$FAILED) if (input.charCodeAt(peg$currPos) === 46 ? (p = peg$c193, peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c194)), p !== peg$FAILED) {
						if (i = [], t = peg$parseHexDigit(), t !== peg$FAILED) for (; t !== peg$FAILED;) i.push(t), t = peg$parseHexDigit();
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
					var e = peg$currPos, r, p, i, t;
					if (peg$c197.test(input.charAt(peg$currPos)) ? (r = input.charAt(peg$currPos), peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c198)), r !== peg$FAILED) if (peg$c199.test(input.charAt(peg$currPos)) ? (p = input.charAt(peg$currPos), peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c200)), p === peg$FAILED && (p = null), p !== peg$FAILED) {
						if (i = [], peg$c148.test(input.charAt(peg$currPos)) ? (t = input.charAt(peg$currPos), peg$currPos++) : (t = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c149)), t !== peg$FAILED) for (; t !== peg$FAILED;) i.push(t), peg$c148.test(input.charAt(peg$currPos)) ? (t = input.charAt(peg$currPos), peg$currPos++) : (t = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c149));
						else i = peg$FAILED;
						i !== peg$FAILED ? (peg$savedPos = e, r = peg$c201(r, p, i), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseBinaryExponent() {
					var e = peg$currPos, r, p, i, t;
					if (peg$c202.test(input.charAt(peg$currPos)) ? (r = input.charAt(peg$currPos), peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c203)), r !== peg$FAILED) if (peg$c199.test(input.charAt(peg$currPos)) ? (p = input.charAt(peg$currPos), peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c200)), p === peg$FAILED && (p = null), p !== peg$FAILED) {
						if (i = [], peg$c148.test(input.charAt(peg$currPos)) ? (t = input.charAt(peg$currPos), peg$currPos++) : (t = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c149)), t !== peg$FAILED) for (; t !== peg$FAILED;) i.push(t), peg$c148.test(input.charAt(peg$currPos)) ? (t = input.charAt(peg$currPos), peg$currPos++) : (t = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c149));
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
					var e = peg$currPos, r, p, i, t, $;
					if (input.charCodeAt(peg$currPos) === 76 ? (r = peg$c208, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c209)), r === peg$FAILED && (r = null), r !== peg$FAILED) if (input.charCodeAt(peg$currPos) === 39 ? (p = peg$c210, peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c211)), p !== peg$FAILED) {
						for (i = [], t = peg$parseChar(); t !== peg$FAILED;) i.push(t), t = peg$parseChar();
						i !== peg$FAILED ? (input.charCodeAt(peg$currPos) === 39 ? (t = peg$c210, peg$currPos++) : (t = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c211)), t !== peg$FAILED ? ($ = peg$parseSpacing(), $ !== peg$FAILED ? (peg$savedPos = e, r = peg$c212(i), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED);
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
					var e = peg$currPos, r, p, i, t;
					return input.charCodeAt(peg$currPos) === 92 ? (r = peg$c215, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c216)), r !== peg$FAILED ? (peg$c167.test(input.charAt(peg$currPos)) ? (p = input.charAt(peg$currPos), peg$currPos++) : (p = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c168)), p !== peg$FAILED ? (peg$c167.test(input.charAt(peg$currPos)) ? (i = input.charAt(peg$currPos), peg$currPos++) : (i = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c168)), i === peg$FAILED && (i = null), i !== peg$FAILED ? (peg$c167.test(input.charAt(peg$currPos)) ? (t = input.charAt(peg$currPos), peg$currPos++) : (t = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c168)), t === peg$FAILED && (t = null), t !== peg$FAILED ? (peg$savedPos = e, r = peg$c220(r, p, i, t), e = r) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED)) : (peg$currPos = e, e = peg$FAILED), e;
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
					var e = peg$currPos, r, p, i, t, $, F, l;
					if (input.charCodeAt(peg$currPos) === 82 ? (r = peg$c231, peg$currPos++) : (r = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c232)), r !== peg$FAILED) {
						if (p = [], i = peg$currPos, peg$c233.test(input.charAt(peg$currPos)) ? (t = input.charAt(peg$currPos), peg$currPos++) : (t = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c234)), t !== peg$FAILED) {
							for ($ = [], F = peg$parseRawStringChar(); F !== peg$FAILED;) $.push(F), F = peg$parseRawStringChar();
							$ !== peg$FAILED ? (peg$c233.test(input.charAt(peg$currPos)) ? (F = input.charAt(peg$currPos), peg$currPos++) : (F = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c234)), F !== peg$FAILED ? (l = peg$parseSpacing(), l !== peg$FAILED ? (peg$savedPos = i, t = peg$c14($), i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						} else peg$currPos = i, i = peg$FAILED;
						if (i !== peg$FAILED) for (; i !== peg$FAILED;) if (p.push(i), i = peg$currPos, peg$c233.test(input.charAt(peg$currPos)) ? (t = input.charAt(peg$currPos), peg$currPos++) : (t = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c234)), t !== peg$FAILED) {
							for ($ = [], F = peg$parseRawStringChar(); F !== peg$FAILED;) $.push(F), F = peg$parseRawStringChar();
							$ !== peg$FAILED ? (peg$c233.test(input.charAt(peg$currPos)) ? (F = input.charAt(peg$currPos), peg$currPos++) : (F = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c234)), F !== peg$FAILED ? (l = peg$parseSpacing(), l !== peg$FAILED ? (peg$savedPos = i, t = peg$c14($), i = t) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED)) : (peg$currPos = i, i = peg$FAILED);
						} else peg$currPos = i, i = peg$FAILED;
						else p = peg$FAILED;
						p !== peg$FAILED ? (peg$savedPos = e, r = peg$c235(p), e = r) : (peg$currPos = e, e = peg$FAILED);
					} else peg$currPos = e, e = peg$FAILED;
					return e;
				}
				function peg$parseEscapedStringLiteral() {
					var e = peg$currPos, r = [], p = peg$currPos, i, t, $, F;
					if (peg$c233.test(input.charAt(peg$currPos)) ? (i = input.charAt(peg$currPos), peg$currPos++) : (i = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c234)), i !== peg$FAILED) {
						for (t = [], $ = peg$parseStringChar(); $ !== peg$FAILED;) t.push($), $ = peg$parseStringChar();
						t !== peg$FAILED ? (peg$c233.test(input.charAt(peg$currPos)) ? ($ = input.charAt(peg$currPos), peg$currPos++) : ($ = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c234)), $ !== peg$FAILED ? (F = peg$parseSpacing(), F !== peg$FAILED ? (peg$savedPos = p, i = peg$c14(t), p = i) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED);
					} else peg$currPos = p, p = peg$FAILED;
					if (p !== peg$FAILED) for (; p !== peg$FAILED;) if (r.push(p), p = peg$currPos, peg$c233.test(input.charAt(peg$currPos)) ? (i = input.charAt(peg$currPos), peg$currPos++) : (i = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c234)), i !== peg$FAILED) {
						for (t = [], $ = peg$parseStringChar(); $ !== peg$FAILED;) t.push($), $ = peg$parseStringChar();
						t !== peg$FAILED ? (peg$c233.test(input.charAt(peg$currPos)) ? ($ = input.charAt(peg$currPos), peg$currPos++) : ($ = peg$FAILED, peg$silentFails === 0 && peg$fail(peg$c234)), $ !== peg$FAILED ? (F = peg$parseSpacing(), F !== peg$FAILED ? (peg$savedPos = p, i = peg$c14(t), p = i) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED)) : (peg$currPos = p, p = peg$FAILED);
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
	})), require_PEGUtil = __commonJSMin(((e, r, p) => {
		var i;
		(function(t, $, F) {
			typeof r == "object" && typeof r.exports == "object" ? r.exports = F(t) : typeof i == "function" && typeof i.amd < "u" ? i($, function() {
				return F(t);
			}) : t[$] = F(t);
		})(typeof global < "u" ? global : typeof window < "u" ? window : p, "PEGUtil", function() {
			var t = {};
			t.makeAST = function(l, u) {
				return function() {
					return u.util.__makeAST.call(null, l().start.line, l().start.column, l().start.offset, arguments);
				};
			}, t.makeUnroll = function(F, l) {
				return function(u, f, E) {
					if (typeof f != "object" || !(f instanceof Array)) throw new l.util.__SyntaxError("unroll: invalid list argument for unrolling", typeof f, "Array", F());
					if (typeof E < "u") {
						typeof E == "number" && (E = [E]);
						var L = [];
						u !== null && L.push(u);
						for (var h = 0; h < f.length; h++) for (var v = 0; v < E.length; v++) L.push(f[h][E[v]]);
						return L;
					} else return u !== null && f.unshift(u), f;
				};
			};
			var $ = function(F, l) {
				var u = F.length, f = l - 20;
				f < 0 && (f = 0);
				var E = l + 20;
				E > u && (E = u);
				var L = function(v) {
					return v.charCodeAt(0).toString(16).toUpperCase();
				}, h = function(v, T, m) {
					return v.substr(T, m).replace(/\\/g, "\\\\").replace(/\x08/g, "\\b").replace(/\t/g, "\\t").replace(/\n/g, "\\n").replace(/\f/g, "\\f").replace(/\r/g, "\\r").replace(/[\x00-\x07\x0B\x0E\x0F]/g, function(w) {
						return "\\x0" + L(w);
					}).replace(/[\x10-\x1F\x80-\xFF]/g, function(w) {
						return "\\x" + L(w);
					}).replace(/[\u0100-\u0FFF]/g, function(w) {
						return "\\u0" + L(w);
					}).replace(/[\u1000-\uFFFF]/g, function(w) {
						return "\\u" + L(w);
					});
				};
				return {
					prolog: h(F, f, l - f),
					token: h(F, l, 1),
					epilog: h(F, l + 1, E - (l + 1))
				};
			};
			return t.parse = function(F, l, u) {
				if (typeof F != "object") throw new Error("invalid parser object (not an object)");
				if (typeof F.parse != "function") throw new Error("invalid parser object (no \"parse\" function)");
				if (typeof l != "string") throw new Error("invalid input text (not a string)");
				if (typeof u < "u" && typeof u != "object") throw new Error("invalid options (not an object)");
				typeof u > "u" && (u = {});
				var f = {
					ast: null,
					error: null
				};
				try {
					var E;
					typeof u.makeAST == "function" ? E = u.makeAST : E = function(h, v) {
						return {
							line: h().start.line,
							column: h().start.column,
							offset: h().start.offset,
							args: v
						};
					}, u.util = {
						makeUnroll: t.makeUnroll,
						makeAST: t.makeAST,
						__makeAST: E,
						__SyntaxError: F.SyntaxError
					}, f.ast = F.parse(l, u), f.error = null;
				} catch (h) {
					if (f.ast = null, h instanceof F.SyntaxError) {
						var L = function(v, T) {
							return typeof v < "u" ? v : T;
						};
						f.error = {
							line: L(h.location.start.line, 0),
							column: L(h.location.start.column, 0),
							message: h.message,
							found: L(h.found, ""),
							expected: L(h.expected, ""),
							location: $(l, L(h.location.start.offset, 0))
						};
					} else f.error = {
						line: 0,
						column: 0,
						message: h.message,
						found: "",
						expected: "",
						location: $("", 0)
					};
				}
				return f;
			}, t.errorMessage = function(F, l) {
				for (var u = F.location, f = "line " + F.line + " (column " + F.column + "): ", E = "", L = 0; L < f.length + u.prolog.length; L++) E += "-";
				return f + u.prolog + u.token + u.epilog + `
` + E + `^
` + F.message + (l ? "" : `
`);
			}, t;
		});
	})), require_preprocessor = __commonJSMin(((e) => {
		Object.defineProperty(e, "__esModule", { value: !0 }), e.parse = void 0;
		const r = require_prepast(), p = require_PEGUtil(), i = require_interpreter();
		var t = class extends i.BaseInterpreter {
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
				if ("type" in F) return this.currentNode, this.currentNode = F, F.type in this.visitors ? this.visitors[F.type](this, F, l) : this.visitors.unknown(this, F, l);
				this.currentNode = F, this.rt.raiseException("untyped syntax structure: " + JSON.stringify(F));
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
								const v = this.work(f[h]);
								L += v;
							} else {
								let v = -1, T = 0;
								for (; T < E.length;) {
									if (f[h].type === "Identifier" && E[T].val === f[h].val) {
										v = T;
										break;
									}
									T++;
								}
								if (v >= 0) {
									let m = "";
									for (T = 0; T < u[v].length;) m += this.work(u[v][T]), T++;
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
			return new t(F).parse(l);
		}
		e.parse = $;
	})), require_debugger = __commonJSMin(((e) => {
		Object.defineProperty(e, "__esModule", { value: !0 });
		var r = class {
			constructor(p, i) {
				this.src = p || "", this.srcByLines = (i || p || "").split(`
`), this.prevNode = null, this.done = !1, this.conditions = {
					isStatement(t, $) {
						return $ != null ? $.type.indexOf("Statement") >= 0 : void 0;
					},
					positionChanged(t, $) {
						return t?.eOffset !== $.eOffset || t?.sOffset !== $.sOffset;
					},
					lineChanged(t, $) {
						return t?.sLine !== $.sLine;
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
					for (const t of Object.keys(this.stopConditions)) if (this.stopConditions[t] && this.conditions[t](this.prevNode, i)) return !1;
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
					const i = /* @__PURE__ */ new Set(), t = [];
					for (let $ = this.rt.scope.length - 1; $ >= 0; $--) for (p of Object.keys(this.rt.scope[$].variables)) {
						const F = this.rt.scope[$].variables[p];
						typeof F == "object" && "t" in F && "v" in F && (i.has(p) || (i.add(p), t.push({
							name: p,
							type: this.rt.makeTypeString(F.t),
							value: this.rt.makeValueString(F)
						})));
					}
					return t;
				}
			}
		};
		e.default = r;
	})), require_iostream = __commonJSMin(((e, r) => {
		const p = function(t) {
			const $ = /^\s*/.exec(t);
			return $ && $.length > 0 ? t.substring($[0].length) : t;
		}, i = function(t, $, F, l) {
			const u = $.exec(F);
			if (u == null || u.length === 0) t.raiseException("input format mismatch " + t.makeTypeString(l) + " with buffer=" + F);
			else return u;
		};
		r.exports = { load(t) {
			const { stdio: $ } = t.config, F = t.newClass("istream", []), l = {
				t: F,
				v: {
					buf: $.drain(),
					istream: $,
					members: {}
				},
				left: !1
			};
			t.scope[0].variables.cin = l;
			const u = t.normalPointerType(t.charTypeLiteral);
			t.types[t.getTypeSignature(F)] = {
				father: "object",
				handlers: { "o(>>)": { default(m, w, U) {
					U.left || m.raiseException("only left value can be used as storage"), m.isPrimitiveType(U.t) || m.raiseException(">> operator in istream cannot accept " + m.makeTypeString(U.t));
					let G = w.v.buf;
					w.v.eofbit = G.length === 0;
					let q, Y;
					switch (U.t.name) {
						case "char":
						case "signed char":
						case "unsigned char":
							G = p(G), q = i(m, /^./, G, U.t), Y = q[0].charCodeAt(0);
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
							G = p(G), q = i(m, /^[-+]?(?:([0-9]*)([eE]\+?[0-9]+)?)|0/, G, U.t), Y = parseInt(q[0], 10);
							break;
						case "float":
						case "double":
							G = p(G), q = i(m, /^[-+]?(?:[0-9]*\.[0-9]+([eE][-+]?[0-9]+)?)|(?:([1-9][0-9]*)([eE]\+?[0-9]+)?)/, G, U.t), Y = parseFloat(q[0]);
							break;
						case "bool":
							G = p(G), q = i(m, /^(true|false)/, G, U.t), Y = q[0] === "true";
							break;
						default: m.raiseException(">> operator in istream cannot accept " + m.makeTypeString(U.t));
					}
					const J = q[0].length;
					return w.v.failbit = J === 0, w.v.failbit || (U.v = m.val(U.t, Y).v, w.v.buf = G.substring(J)), w;
				} } }
			};
			const f = function(m, w, U) {
				m.isStringType(U.t) || m.raiseException("only a pointer to string can be used as storage");
				let G = w.v.buf;
				w.v.eofbit = G.length === 0, G = p(G);
				const q = i(m, /^\S*/, G, U.t)[0];
				w.v.failbit = q.length === 0, w.v.buf = G.substring(q.length);
				const Y = U.v.position, J = U.v.target;
				J.length - Y <= q.length && m.raiseException(`target string buffer is ${q.length - (J.length - Y)} too short`);
				for (let oe = 0, ne = q.length, Fe = 0 <= ne; Fe ? oe < ne : oe > ne; Fe ? oe++ : oe--) J[oe + Y] = m.val(m.charTypeLiteral, q.charCodeAt(oe));
				return J[q.length + Y] = m.val(m.charTypeLiteral, 0), w;
			};
			t.regOperator(f, l.t, ">>", [u], l.t);
			const E = function(m, w, U, G, q) {
				let Y;
				m.isStringType(U.t) || m.raiseException("only a pointer to string can be used as storage");
				const J = G.v, oe = q != null ? String.fromCharCode(q.v) : `
`, ne = w.v.buf;
				w.v.eofbit = ne.length === 0;
				let Fe = i(m, new RegExp(`^[^${oe}]*`), ne, U.t)[0];
				Fe.length + 1 > J && (Fe = Fe.substring(0, J - 1)), ne.charAt(Fe.length) === oe.charAt(0) ? (Y = !0, w.v.failbit = !1) : w.v.failbit = Fe.length === 0, w.v.buf = ne.substring(Fe.length + (Y ? 1 : 0));
				const Ce = U.v.position, Oe = U.v.target;
				Oe.length - Ce <= Fe.length && m.raiseException(`target string buffer is ${Fe.length - (Oe.length - Ce)} too short`);
				for (let Se = 0, _e = Fe.length, Ar = 0 <= _e; Ar ? Se < _e : Se > _e; Ar ? Se++ : Se--) Oe[Se + Ce] = m.val(m.charTypeLiteral, Fe.charCodeAt(Se));
				return Oe[Fe.length + Ce] = m.val(m.charTypeLiteral, 0), w;
			};
			t.regFunc(E, l.t, "getline", [
				u,
				t.intTypeLiteral,
				t.charTypeLiteral
			], l.t), t.regFunc(E, l.t, "getline", [u, t.intTypeLiteral], l.t);
			const L = function(m, w) {
				const U = w.v.buf;
				if (w.v.eofbit = U.length === 0, w.v.eofbit) return m.val(m.intTypeLiteral, -1);
				{
					const G = i(m, /^.|[\r\n]/, U, m.charTypeLiteral);
					w.v.buf = U.substring(G.length);
					const q = G[0].charCodeAt(0);
					return m.val(m.intTypeLiteral, q);
				}
			};
			t.regFunc(L, l.t, "get", [], t.intTypeLiteral);
			const h = (m, w) => m.val(m.boolTypeLiteral, !w.v.failbit);
			t.regOperator(h, l.t, "bool", [], t.boolTypeLiteral);
			const v = {
				t: t.newClass("ostream", []),
				v: {
					ostream: $,
					members: {}
				},
				left: !1
			};
			t.scope[0].variables.cout = v, t.types[t.getTypeSignature(v.t)] = {
				father: "object",
				handlers: { "o(<<)": { default(m, w, U) {
					let G;
					return w.manipulators != null && (U = w.manipulators.use(U)), m.isPrimitiveType(U.t) ? U.t.name.indexOf("char") >= 0 ? G = String.fromCharCode(U.v) : U.t.name === "bool" ? G = U.v ? "1" : "0" : G = U.v.toString() : m.isStringType(U) ? G = m.getStringFromCharArray(U) : m.raiseException("<< operator in ostream cannot accept " + m.makeTypeString(U.t)), w.v.ostream.write(G), w;
				} } }
			};
			const T = t.val(t.charTypeLiteral, 10);
			t.scope[0].variables.endl = T;
		} };
	})), require_cctype = __commonJSMin(((e, r) => {
		r.exports = { load(p) {
			p.regFunc((function(i, t, $) {
				const F = i.getFunc("global", "isdigit", [i.intTypeLiteral])(i, t, $);
				return F.v ? F : i.getFunc("global", "isalpha", [i.intTypeLiteral])(i, t, $);
			}), "global", "isalnum", [p.intTypeLiteral], p.intTypeLiteral), p.regFunc((function(i, t, $) {
				const F = $.v >= 48 && $.v <= 57 ? 1 : 0;
				return i.val(i.intTypeLiteral, F);
			}), "global", "isdigit", [p.intTypeLiteral], p.intTypeLiteral), p.regFunc((function(i, t, $) {
				const F = i.getFunc("global", "isupper", [i.intTypeLiteral])(i, t, $);
				return F.v ? F : i.getFunc("global", "islower", [i.intTypeLiteral])(i, t, $);
			}), "global", "isalpha", [p.intTypeLiteral], p.intTypeLiteral), p.regFunc((function(i, t, $) {
				const F = [
					32,
					9,
					10,
					11,
					12,
					13
				].includes($.v) ? 1 : 0;
				return i.val(i.intTypeLiteral, F);
			}), "global", "isspace", [p.intTypeLiteral], p.intTypeLiteral), p.regFunc((function(i, t, $) {
				const F = $.v >= 0 && $.v <= 31 || $.v === 127 ? 1 : 0;
				return i.val(i.intTypeLiteral, F);
			}), "global", "iscntrl", [p.intTypeLiteral], p.intTypeLiteral), p.regFunc((function(i, t, $) {
				const F = $.v > 31 && $.v !== 127 ? 1 : 0;
				return i.val(i.intTypeLiteral, F);
			}), "global", "isprint", [p.intTypeLiteral], p.intTypeLiteral), p.regFunc((function(i, t, $) {
				let F = i.getFunc("global", "isspace", [i.intTypeLiteral])(i, t, $);
				return !F.v && (F = i.getFunc("global", "isgraph", [i.intTypeLiteral])(i, t, $), !F.v) ? i.val(i.intTypeLiteral, 1) : i.val(i.intTypeLiteral, 0);
			}), "global", "isgraph", [p.intTypeLiteral], p.intTypeLiteral), p.regFunc((function(i, t, $) {
				const F = $.v >= 97 && $.v <= 122 ? 1 : 0;
				return i.val(i.intTypeLiteral, F);
			}), "global", "islower", [p.intTypeLiteral], p.intTypeLiteral), p.regFunc((function(i, t, $) {
				const F = $.v >= 65 && $.v <= 90 ? 1 : 0;
				return i.val(i.intTypeLiteral, F);
			}), "global", "isupper", [p.intTypeLiteral], p.intTypeLiteral), p.regFunc((function(i, t, $) {
				let F = i.getFunc("global", "isgraph", [i.intTypeLiteral])(i, t, $);
				return F.v && (F = i.getFunc("global", "isalnum", [i.intTypeLiteral])(i, t, $), !F.v) ? i.val(i.intTypeLiteral, 1) : i.val(i.intTypeLiteral, 0);
			}), "global", "ispunct", [p.intTypeLiteral], p.intTypeLiteral), p.regFunc((function(i, t, $) {
				const F = $.v >= 65 && $.v <= 70 || $.v >= 97 && $.v <= 102 || $.v >= 48 && $.v <= 57 ? 1 : 0;
				return i.val(i.intTypeLiteral, F);
			}), "global", "isxdigit", [p.intTypeLiteral], p.intTypeLiteral), p.regFunc((function(i, t, $) {
				return i.getFunc("global", "isupper", [i.intTypeLiteral])(i, t, $).v ? i.val(i.intTypeLiteral, $.v + 32) : $;
			}), "global", "tolower", [p.intTypeLiteral], p.intTypeLiteral), p.regFunc((function(i, t, $) {
				return i.getFunc("global", "islower", [i.intTypeLiteral])(i, t, $).v ? i.val(i.intTypeLiteral, $.v - 32) : $;
			}), "global", "toupper", [p.intTypeLiteral], p.intTypeLiteral);
		} };
	})), require_cstring_strcpy = __commonJSMin(((e, r) => {
		r.exports = function(p, i, t, $) {
			if (p.isArrayType(t) && p.isArrayType($)) {
				const F = $.v.target;
				let l = $.v.position;
				const u = t.v.target;
				let f = t.v.position;
				for (; l < F.length && f < u.length && F[l].v !== 0;) u[f] = p.clone(F[l]), l++, f++;
				l === F.length ? p.raiseException("source string does not have a pending \"\\0\"") : f === u.length - 1 ? p.raiseException("destination array is not big enough") : u[f] = p.val(p.charTypeLiteral, 0);
			} else p.raiseException("destination or source is not an array");
			return t;
		};
	})), require_cstring = __commonJSMin(((e, r) => {
		r.exports = { load(p) {
			const i = p.normalPointerType(p.charTypeLiteral), t = p.primitiveType("unsigned int"), $ = require_cstring_strcpy();
			return p.regFunc($, "global", "strcpy", [i, i], i), p.regFunc((function(F, l, u, f, E) {
				if (F.isArrayType(u.t) && F.isArrayType(f.t)) {
					const L = f.v.target;
					let h = f.v.position;
					const v = u.v.target;
					let T = u.v.position, m = E.v;
					for (; m > 0 && h < L.length && T < v.length - 1 && L[h].v !== 0;) v[T] = F.clone(L[h]), m--, h++, T++;
					if (L[h].v === 0) for (; m > 0 && T < v.length;) v[T++] = F.val(F.charTypeLiteral, 0);
					h === L.length ? F.raiseException("source string does not have a pending \"\\0\"") : T === v.length - 1 && F.raiseException("destination array is not big enough");
				} else F.raiseException("destination or source is not an array");
				return u;
			}), "global", "strncpy", [
				i,
				i,
				t
			], i), p.regFunc((function(F, l, u, f) {
				if (F.isArrayType(u.t) && F.isArrayType(f.t)) {
					let E;
					if (f.v.target === u.v.target) {
						let v;
						const T = f.v.position, m = u.v.position;
						T < m ? (v = F.getFunc("global", "strlen", [i])(F, null, f).v, T + v + 1 >= m && F.raiseException("overlap is not allowed")) : (v = F.getFunc("global", "strlen", [i])(F, null, f).v, E = F.getFunc("global", "strlen", [i])(F, null, u).v, m + v + E + 1 >= T && F.raiseException("overlap is not allowed"));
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
						let v;
						const T = f.v.position, m = u.v.position, w = E.v;
						T < m ? (v = F.getFunc("global", "strlen", [i])(F, null, f).v, v > w && (v = w), T + v + 1 >= m && F.raiseException("overlap is not allowed")) : (v = F.getFunc("global", "strlen", [i])(F, null, f).v, v > w && (v = w), L = F.getFunc("global", "strlen", [i])(F, null, u).v, m + v + L + 1 >= T && F.raiseException("overlap is not allowed"));
					}
					L = F.getFunc("global", "strlen", [i])(F, null, u).v;
					const h = F.val(i, F.makeArrayPointerValue(u.v.target, u.v.position + L));
					return F.getFunc("global", "strncpy", [
						i,
						i,
						t
					])(F, null, h, f, E);
				} else F.raiseException("destination or source is not an array");
				return u;
			}), "global", "strncat", [
				i,
				i,
				t
			], i), p.regFunc((function(F, l, u) {
				if (F.isArrayType(u)) {
					const f = u.v.target;
					let E = u.v.position;
					for (; E < f.length && f[E].v !== 0;) E++;
					return E === f.length ? F.raiseException("target string does not have a pending \"\\0\"") : F.val(F.intTypeLiteral, E - u.v.position);
				} else return F.raiseException("target is not an array");
			}), "global", "strlen", [i], t), p.regFunc((function(F, l, u, f) {
				if (F.isArrayType(u) && F.isArrayType(f)) {
					const E = f.v.target;
					let L = f.v.position;
					const h = u.v.target;
					let v = u.v.position;
					for (; L < E.length && v < h.length && E[L].v === h[L].v;) L++, v++;
					return F.val(F.intTypeLiteral, h[L].v - E[L].v);
				} else return F.raiseException("str1 or str2 is not an array");
			}), "global", "strcmp", [i, i], p.intTypeLiteral), p.regFunc((function(F, l, u, f, E) {
				if (F.isArrayType(u) && F.isArrayType(f)) {
					const L = f.v.target;
					let h = f.v.position;
					const v = u.v.target;
					let T = u.v.position, m = E.v;
					for (; m > 0 && h < L.length && T < v.length && L[h].v === v[h].v;) h++, T++, m--;
					return F.val(F.intTypeLiteral, v[h].v - L[h].v);
				} else return F.raiseException("str1 or str2 is not an array");
			}), "global", "strncmp", [
				i,
				i,
				t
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
						let v = f.v.position, T = L;
						for (; v < h.length && u.v.target[T].v === f.v.target[v].v;) T++, v++;
						if (v === h.length) break;
						L++;
					}
					return E[L].v === 0 ? F.val(i, F.nullPointerValue) : L === E.length ? F.raiseException("target string does not have a pending \"\\0\"") : F.val(i, F.makeArrayPointerValue(E, L));
				} else return F.raiseException("str1 or str2 is not an array");
			}), "global", "strstr", [i, p.charTypeLiteral], i);
		} };
	})), require_cmath = __commonJSMin(((e, r) => {
		r.exports = { load(p) {
			const i = p.doubleTypeLiteral, t = "global";
			p.regFunc((($, F, l) => $.val(i, Math.cos(l.v))), t, "cos", [i], i), p.regFunc((($, F, l) => $.val(i, Math.sin(l.v))), t, "sin", [i], i), p.regFunc((($, F, l) => $.val(i, Math.tan(l.v))), t, "tan", [i], i), p.regFunc((($, F, l) => $.val(i, Math.acos(l.v))), t, "acos", [i], i), p.regFunc((($, F, l) => $.val(i, Math.asin(l.v))), t, "asin", [i], i), p.regFunc((($, F, l) => $.val(i, Math.atan(l.v))), t, "atan", [i], i), p.regFunc((($, F, l, u) => $.val(i, Math.atan(l.v / u.v))), t, "atan2", [i, i], i), p.regFunc((($, F, l) => $.val(i, Math.cosh(l.v))), t, "cosh", [i], i), p.regFunc((($, F, l) => $.val(i, Math.sinh(l.v))), t, "sinh", [i], i), p.regFunc((($, F, l) => $.val(i, Math.tanh(l.v))), t, "tanh", [i], i), p.regFunc((($, F, l) => $.val(i, Math.acosh(l.v))), t, "acosh", [i], i), p.regFunc((($, F, l) => $.val(i, Math.asinh(l.v))), t, "asinh", [i], i), p.regFunc((($, F, l) => $.val(i, Math.atanh(l.v))), t, "atanh", [i], i), p.regFunc((($, F, l) => $.val(i, Math.exp(l.v))), t, "exp", [i], i), p.regFunc((($, F, l) => $.val(i, Math.log(l.v))), t, "log", [i], i), p.regFunc((($, F, l) => $.val(i, Math.log10(l.v))), t, "log10", [i], i), p.regFunc((($, F, l, u) => $.val(i, Math.pow(l.v, u.v))), t, "pow", [i, i], i), p.regFunc((($, F, l) => $.val(i, Math.sqrt(l.v))), t, "sqrt", [i], i), p.regFunc((($, F, l) => $.val(i, Math.ceil(l.v))), t, "ceil", [i], i), p.regFunc((($, F, l) => $.val(i, Math.floor(l.v))), t, "floor", [i], i), p.regFunc((($, F, l) => $.val(i, Math.abs(l.v))), t, "fabs", [i], i), p.regFunc((($, F, l) => $.val(i, Math.abs(l.v))), t, "abs", [i], i);
		} };
	})), require___vite_browser_external = __commonJSMin(((e, r) => {
		r.exports = {};
	})), node_stream_exports = __exportAll({ Stream: () => Stream }), Stream, init_node_stream = __esmMin((() => {
		Stream = class {};
	})), require_printf = __commonJSMin(((e, r) => {
		var p = require___vite_browser_external(), i = function($, F, l, u) {
			for (var f = [], E, L, h = 0; E = F.exec($);) {
				if (L = $.slice(h, F.lastIndex - E[0].length), L.length && f.push(L), l) {
					var v = l.apply(u, E.slice(1).concat(f.length));
					typeof v < "u" && (v.specifier === "%" ? f.push("%") : f.push(v));
				}
				h = F.lastIndex;
			}
			return L = $.slice(h), L.length && f.push(L), f;
		}, t = function($) {
			this._mapped = !1, this._format = $, this._tokens = i($, this._re, this._parseDelim, this);
		};
		t.prototype._re = /\%(?:\(([\w_.]+)\)|([1-9]\d*)\$)?([0 +\-\#]*)(\*|\d+)?(?:(\.)(\*|\d+)?)?[hlL]?([\%bscdeEfFgGioOuxX])/g, t.prototype._parseDelim = function($, F, l, u, f, E, L) {
			return $ && (this._mapped = !0), {
				mapping: $,
				intmapping: F,
				flags: l,
				_minWidth: u,
				period: f,
				_precision: E,
				specifier: L
			};
		}, t.prototype._specifiers = {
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
		}, t.prototype.format = function($) {
			if (this._mapped && typeof $ != "object") throw new Error("format requires a mapping");
			for (var F = "", l = 0, u = 0, f; u < this._tokens.length; u++) if (f = this._tokens[u], typeof f == "string") F += f;
			else {
				if (this._mapped) {
					for (var E = f.mapping.split("."), L = $, h = 0, v = E.length; h < v && (L = L[E[h]], !(typeof L > "u")); h++);
					if (typeof L > "u") throw new Error("missing key '" + f.mapping + "'");
					f.arg = L;
				} else {
					if (f.intmapping && (l = parseInt(f.intmapping) - 1), l >= arguments.length) throw new Error("got " + arguments.length + " printf arguments, insufficient for '" + this._format + "'");
					f.arg = arguments[l++];
				}
				if (!f.compiled) {
					f.compiled = !0, f.sign = "", f.zeroPad = !1, f.rightJustify = !1, f.alternative = !1;
					for (var T = {}, m = f.flags.length; m--;) {
						var w = f.flags.charAt(m);
						switch (T[w] = !0, w) {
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
					var U = this._specifiers[f.specifier];
					if (typeof U > "u") throw new Error("unexpected specifier '" + f.specifier + "'");
					if (U.extend) {
						var G = this._specifiers[U.extend];
						for (var q in G) U[q] = G[q];
						delete U.extend;
					}
					for (var Y in U) f[Y] = U[Y];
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
		}, t.prototype._zeros10 = "0000000000", t.prototype._spaces10 = "          ", t.prototype.formatInt = function($) {
			var F = parseInt($.arg);
			if (!isFinite(F)) {
				if (typeof $.arg != "number") throw new Error("format argument '" + $.arg + "' not an integer; parseInt returned " + F);
				F = 0;
			}
			F < 0 && ($.isUnsigned || $.base != 10) && (F = 0xffffffff + F + 1), F < 0 ? ($.arg = (-F).toString($.base), this.zeroPad($), $.arg = "-" + $.arg) : ($.arg = F.toString($.base), !F && !$.precision ? $.arg = "" : this.zeroPad($), $.sign && ($.arg = $.sign + $.arg)), $.base == 16 && ($.alternative && ($.arg = "0x" + $.arg), $.arg = $.toUpper ? $.arg.toUpperCase() : $.arg.toLowerCase()), $.base == 8 && $.alternative && $.arg.charAt(0) != "0" && ($.arg = "0" + $.arg);
		}, t.prototype.formatDouble = function($) {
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
		}, t.prototype.formatObject = function($) {
			var F = $.period === "." ? $.precision : null;
			$.arg = p.inspect($.arg, {
				showHidden: !$.alternative,
				depth: F,
				colors: $.sign,
				compact: !0
			});
		}, t.prototype.zeroPad = function($, F) {
			F = arguments.length == 2 ? F : $.precision;
			var l = !1;
			typeof $.arg != "string" && ($.arg = "" + $.arg), $.arg.substr(0, 1) === "-" && (l = !0, $.arg = $.arg.substr(1));
			for (var u = F - 10; $.arg.length < u;) $.arg = $.rightJustify ? $.arg + this._zeros10 : this._zeros10 + $.arg;
			var f = F - $.arg.length;
			$.arg = $.rightJustify ? $.arg + this._zeros10.substring(0, f) : this._zeros10.substring(0, f) + $.arg, l && ($.arg = "-" + $.arg);
		}, t.prototype.fitField = function($) {
			if ($.maxWidth >= 0 && $.arg.length > $.maxWidth && ($.arg = $.arg.substring(0, $.maxWidth)), $.zeroPad) {
				this.zeroPad($, $.minWidth);
				return;
			}
			this.spacePad($);
		}, t.prototype.spacePad = function($, F) {
			F = arguments.length == 2 ? F : $.minWidth, typeof $.arg != "string" && ($.arg = "" + $.arg);
			for (var l = F - 10; $.arg.length < l;) $.arg = $.rightJustify ? $.arg + this._spaces10 : this._spaces10 + $.arg;
			var u = F - $.arg.length;
			$.arg = $.rightJustify ? $.arg + this._spaces10.substring(0, u) : this._spaces10.substring(0, u) + $.arg;
		}, r.exports = function() {
			var $ = Array.prototype.slice.call(arguments), F, l;
			$[0] instanceof (init_node_stream(), __requireESM(node_stream_exports)).Stream && (F = $.shift()), l = $.shift();
			var u = new t(l), f = u.format.apply(u, $);
			if (F) F.write(f);
			else return f;
		}, r.exports.Formatter = t;
	})), require_cstdio = __commonJSMin(((e, r) => {
		const p = require_printf(), i = 0, t = function(l, u) {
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
				const v = [];
				for (; (h = L.exec(u)) != null;) {
					const T = t(l, h[1]);
					f.length <= E && l.raiseException(`insufficient arguments (at least ${E + 1} is required)`);
					const m = f[E++], w = l.cast(T, m);
					l.isStringType(w) ? v.push(l.getStringFromCharArray(w)) : ((w.v == null || typeof w.v == "number" && isNaN(w.v)) && l.raiseException("uninitialized value when using printf"), v.push(w.v));
				}
				return v;
			})();
		};
		function F(l, u, f) {
			const E = [], L = l < u, h = f ? L ? u + 1 : u - 1 : u;
			for (let v = l; L ? v < h : v > h; L ? v++ : v--) E.push(v);
			return E;
		}
		r.exports = { load(l) {
			const u = l.normalPointerType(l.charTypeLiteral), { stdio: f } = l.config;
			let E = f.drain();
			const L = function() {
				let M = "";
				if (E.length > 0) return M = E[0], E = E.substr(1), M;
				throw new Error("EOF");
			}, h = function() {
				let M;
				const X = E.indexOf(`
`);
				return X > -1 ? (M = E.substr(0, X), E = E.replace(`${M}
`, "")) : (M = E, E = ""), M;
			}, v = require_cstring_strcpy(), T = function(M, ...X) {
				if (l.isStringType(M.t)) {
					const H = l.getStringFromCharArray(M), se = $(l, H, ...X), V = p(H, ...se);
					return l.makeCharArrayFromString(V);
				} else l.raiseException("format must be a string");
			}, m = function(M, X, H, se, ...V) {
				const pe = T(se, ...V);
				return v(M, null, [H, pe]), M.val(M.intTypeLiteral, pe.v.target.length);
			};
			l.regFunc(m, "global", "sprintf", [
				u,
				u,
				"?"
			], l.intTypeLiteral);
			const w = function(M, X, H, ...se) {
				const V = T(H, ...se), pe = M.getStringFromCharArray(V);
				return f.write(pe), M.val(M.intTypeLiteral, V.v.target.length);
			};
			l.regFunc(w, "global", "printf", [u, "?"], l.intTypeLiteral);
			const U = function(M, X) {
				try {
					const H = L();
					return M.val(M.intTypeLiteral, H.charCodeAt(0));
				} catch {
					return M.val(M.intTypeLiteral, i);
				}
			};
			l.regFunc(U, "global", "getchar", [], l.intTypeLiteral);
			const G = function(M, X, H) {
				const se = h(), V = H.v.target;
				for (let pe = 0, te = se.length, ce = 0 <= te; ce ? pe <= te : pe >= te; ce ? pe++ : pe--) try {
					V[pe] = M.val(M.charTypeLiteral, se.charCodeAt(pe));
				} catch {
					V[pe] = M.val(M.charTypeLiteral, 0);
				}
				return V[se.length] = M.val(M.charTypeLiteral, 0), M.val(u, H.v);
			};
			l.regFunc(G, "global", "gets", [u], u);
			const q = function(M, X, H) {
				const se = M.makeCharArrayFromString("%c");
				return w(M, null, se, H), H;
			};
			l.regFunc(q, "global", "putchar", [l.charTypeLiteral], l.intTypeLiteral);
			const Y = function(M, X, H) {
				const se = M.makeCharArrayFromString("%s");
				return w(M, null, se, H), M.val(M.intTypeLiteral, 1);
			};
			l.regFunc(Y, "global", "puts", [u], l.intTypeLiteral);
			const J = {
				a: 97,
				f: 102,
				A: 65,
				F: 70,
				0: 48,
				8: 56,
				9: 57
			}, oe = function(M) {
				let X = 0, H = 0;
				M = M.replace(/^[0O][Xx]/, "");
				for (let V = M.length - 1; V >= 0; V--) {
					const pe = se(M[V], H++);
					if (pe !== null) X += pe;
					else throw new Error("invalid hex " + M);
				}
				function se(V, pe) {
					let te;
					const ce = V.charCodeAt(0);
					if (J.a <= ce && ce <= J.f) te = ce - J.a + 10;
					else if (J.A <= ce && ce <= J.F) te = ce - J.a + 10;
					else if (J[0] < ce && ce <= J[9]) te = ce - J[0];
					else throw new Error(`Invalid ascii [${V}]`);
					return te *= Math.pow(16, pe), te;
				}
				return X;
			}, ne = function(M) {
				M = M.replace(/^0/, "");
				let X = 0, H = 0;
				for (let V = M.length - 1; V >= 0; V--) {
					const pe = se(M[V], H++);
					if (pe !== null) X += pe;
					else throw new Error(`invalid octal ${M}`);
				}
				function se(V, pe) {
					let te = null;
					const ce = V.charCodeAt(0);
					if (ce >= J[0] && ce <= J[8]) te = ce - J[0];
					else throw new Error(`invalid char at [${V}]`);
					return te *= Math.pow(8, pe), te;
				}
				return X;
			}, Fe = (M) => M.replace(/\[/g, "\\[").replace(/\]/g, "\\]").replace(/\(/g, "\\(").replace(/\)/g, "\\)").replace(/\|/g, "\\|"), Ce = (M) => M.replace(/\\([\sA-Za-z\\]|[0-7]{1,3})/g, function(X, H) {
				switch (H) {
					case "\\": return "\\";
					case "0": return "\0";
					default: return /^\w$/.test(H) ? Se(H) : /^\s$/.test(H) ? H : /([0-7]{1,3})/.test(H) ? Oe(H) : X;
				}
			});
			function Oe(M) {
				const X = ne(M);
				return String.fromCharCode(X);
			}
			function Se(M) {
				switch (M.toLowerCase()) {
					case "b": return "\b";
					case "f": return "\f";
					case "n": return `
`;
					case "r": return "\r";
					case "t": return "	";
					case "v": return "\v";
					default: return M;
				}
			}
			const _e = function(M, X, H, se) {
				let V = E, pe = `(${H})`;
				if (se === "STR" && X.trim().length > 0) {
					const Hr = Fe(M), cr = Fe(X) + "[\\w\\W]*";
					Hr.length && (V = V.replace(new RegExp(Hr), "")), V = V.replace(new RegExp(cr), "");
				} else pe = Fe(M) + pe;
				const te = V.match(new RegExp(pe));
				if (!te) return null;
				const ce = te[1];
				return E = E.substr(E.indexOf(ce)).replace(ce, "").replace(X, ""), ce;
			}, Ar = function(M, X) {
				const H = _e(M, X, "[-]?[A-Za-z0-9]+");
				return H ? H[0] === "0" ? H[1] === "x" || H[1] === "X" ? oe(H) : ne(H) : parseInt(H, 10) : null;
			}, Tr = function(M, X) {
				const H = _e(M, X, "[-]?[0-9]+[.]?[0-9]*");
				return parseFloat(H);
			}, Ke = function(M, X) {
				const H = _e(M, X, "[A-Za-z0-9]+");
				return oe(H);
			}, Ps = function(M, X) {
				const H = _e(M, X, "[A-Za-z0-9]+");
				return ne(H);
			}, bp = function(M, X) {
				let H = _e(M, X, "([\\w\\]=-]|\\S[^\\][^\\ ])+(\\\\[\\w\\ ][\\w\\:]*)*", "STR");
				return /\\/.test(H) && (H = Ce(H)), H;
			}, hs = function(M, X) {
				let H = _e(M, X, ".", "STR");
				return /\\/.test(H) && (H = Ce(H)), H;
			}, ds = function(M, X) {
				let H = _e(M, X, `[^
\r]*`);
				return /\\/.test(H) && (H = Ce(H)), H;
			}, Er = function(M) {
				const X = M.match(/%[A-Za-z]+/), H = M.match(/[^%]*/);
				if (!X) return null;
				const se = X[0];
				let V;
				H ? V = H[0] : V = null;
				const pe = M.substr(M.indexOf(se) + se.length);
				let te;
				switch (se) {
					case "%d":
					case "%ld":
					case "%llu":
					case "%lu":
					case "%u":
						te = Ar(V, pe);
						break;
					case "%c":
						te = hs(V, pe);
						break;
					case "%s":
						te = bp(V, pe);
						break;
					case "%S":
						te = ds(V, pe);
						break;
					case "%x":
					case "%X":
						te = Ke(V, pe);
						break;
					case "%o":
					case "%O":
						te = Ps(V, pe);
						break;
					case "%f":
						te = Tr(V, pe);
						break;
					default: throw new Error("Unknown type \"" + se + "\"");
				}
				return te;
			}, sr = function(M, X) {
				try {
					let H;
					if (l.isNormalPointerType(M)) return l.isNumericType(M.t.targetType) ? (H = l.val(M.t.targetType, X, !0), M.v.target.v = H.v) : (H = l.val(M.t.targetType, X.charCodeAt(0), !0), M.v.target.v = H.v);
					if (l.isArrayType(M)) {
						const se = l.makeCharArrayFromString(X);
						return se.v.target.length > M.v.target.length ? l.raiseException("Not enough memory on pointer") : F(0, se.v.target.length, !0).map((V) => (() => {
							try {
								return M.v.target[V] = se.v.target[V];
							} catch {
								return l.raiseException("Not enough memory on pointer");
							}
						})());
					} else return l.raiseException("Invalid Pointer Type");
				} catch {
					return l.raiseException("Memory overflow");
				}
			}, Cp = function(M) {
				const X = /* @__PURE__ */ new RegExp("[^%]*%[A-Za-z][^%]*", "g"), H = M.match(X);
				return Array.from(H).map((se) => Er(se));
			}, Xr = function(M, X, H, ...se) {
				let V;
				const pe = M.getStringFromCharArray(H), te = Cp(pe);
				for (let ce = 0; ce < te.length; ce++) V = te[ce], sr(se[ce], V);
				return M.val(M.intTypeLiteral, te.length);
			};
			l.regFunc(Xr, "global", "scanf", [u, "?"], l.intTypeLiteral);
			const Je = function(M, X, H, se, ...V) {
				let pe;
				const te = M.getStringFromCharArray(se), ce = M.getStringFromCharArray(H), Hr = E;
				E = ce;
				const cr = Cp(te);
				for (let Ir = 0; Ir < cr.length; Ir++) pe = cr[Ir], sr(V[Ir], pe);
				return E = Hr, M.val(M.intTypeLiteral, cr.length);
			};
			return l.regFunc(Je, "global", "sscanf", [
				u,
				u,
				"?"
			], l.intTypeLiteral);
		} };
	})), require_cstdlib = __commonJSMin(((exports, module) => {
		module.exports = { load(rt) {
			let m_w = 0x75bcd15, m_z = 987654321;
			const mask = 0xffffffff, seed = (e) => m_w = e, random = function() {
				return m_z = 36969 * (m_z & 65535) + (m_z >> 16) & mask, m_w = 18e3 * (m_w & 65535) + (m_w >> 16) & mask, ((m_z << 16) + m_w & mask) / 4294967296 + .5;
			}, pchar = rt.normalPointerType(rt.charTypeLiteral), _atof = function(e, r, p) {
				if (e.isStringType(p.t)) {
					const i = e.getStringFromCharArray(p), t = Number.parseFloat(i);
					return e.val(e.floatTypeLiteral, t);
				} else return e.raiseException("argument is not a string");
			};
			rt.regFunc(_atof, "global", "atof", [pchar], rt.floatTypeLiteral);
			const _atoi = function(e, r, p) {
				if (e.isStringType(p.t)) {
					const i = e.getStringFromCharArray(p), t = Number.parseInt(i, 10);
					return e.val(e.intTypeLiteral, t);
				} else return e.raiseException("argument is not a string");
			};
			rt.regFunc(_atoi, "global", "atoi", [pchar], rt.intTypeLiteral);
			const _atol = function(e, r, p) {
				if (e.isStringType(p.t)) {
					const i = e.getStringFromCharArray(p), t = Number.parseInt(i, 10);
					return e.val(e.longTypeLiteral, t);
				} else return e.raiseException("argument is not a string");
			};
			rt.regFunc(_atol, "global", "atol", [pchar], rt.longTypeLiteral), rt.scope[0].variables.RAND_MAX == null && (rt.scope[0].variables.RAND_MAX = rt.val(rt.intTypeLiteral, 0x7fffffff));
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
				const i = Math.floor(r.length / 2), t = p(e, r[i], i);
				return t === 0 ? i : t > 0 ? binary_search(e, r.slice(i + 1, +r.length + 1 || void 0), p) : binary_search(e, r.slice(0, +(i - 1) + 1 || void 0), p);
			}
			const _bsearch = function(e, r, p, i, t, $, F) {
				if (e.isArrayType(i)) {
					const l = i.v.target, E = binary_search(p, l, function(L, h, v) {
						const T = i.t, m = e.makeArrayPointerValue(l, v), w = e.val(T, m);
						return F.v.target.v.target(e, null, L, w).v;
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
			const _qsort = function(e, r, p, i, t, $) {
				if (e.isArrayType(p)) {
					const F = p.v.target;
					for (let u = 0; u < F.length; u++) {
						const f = F[u];
						f.arrayIndex = u;
					}
					const l = function(u, f) {
						const E = p.t, L = e.makeArrayPointerValue(F, f.arrayIndex), h = e.makeArrayPointerValue(F, u.arrayIndex), v = e.val(E, L), T = e.val(E, L);
						return $.v.target.v.target(e, null, T, v).v;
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
				const t = e.val(e.intTypeLiteral, Math.floor(p.v / i.v)), $ = e.val(e.intTypeLiteral, p.v % i.v);
				return {
					t: div_t_t,
					v: { members: {
						quot: t,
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
				const t = e.val(e.longTypeLiteral, Math.floor(p.v / i.v)), $ = e.val(e.longTypeLiteral, p.v % i.v);
				return {
					t: ldiv_t_t,
					v: { members: {
						quot: t,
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
			const i = function(t, $, F) {
				const l = Math.floor(Date.now() / 1e3);
				return t.val(t.intTypeLiteral, l);
			};
			return p.regFunc(i, "global", "time", [p.longTypeLiteral], p.longTypeLiteral);
		} };
	})), require_iomanip = __commonJSMin(((e, r) => {
		r.exports = { load(p) {
			const i = p.newClass("iomanipulator", []), t = p.simpleType("ostream"), $ = (E, L, h) => ({
				t: i,
				v: {
					name: "setprecision",
					f(v) {
						v.setprecision = h.v;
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
					f(v) {
						v.setw = h.v;
					}
				}
			});
			p.regFunc(l, "global", "setw", [p.intTypeLiteral], i);
			const u = (E, L, h) => ({
				t: i,
				v: {
					name: "setfill",
					f(v) {
						v.setfill = String.fromCharCode(h.v);
					}
				}
			});
			p.regFunc(u, "global", "setfill", [p.charTypeLiteral], i);
			const f = function(E, L, h) {
				return L.manipulators || (L.manipulators = {
					config: {},
					active: {},
					use(v) {
						let T;
						if (E.isNumericType(v) && E.isFloatType(v)) if (this.active.fixed) {
							const m = this.active.setprecision != null ? this.config.setprecision : 6;
							T = v.v.toFixed(m);
						} else this.active.setprecision != null && (T = v.v.toPrecision(this.config.setprecision).replace(/0+$/, ""));
						if (this.active.setw != null) {
							let m;
							if (this.active.setfill != null ? m = this.config.setfill : m = " ", !(E.isTypeEqualTo(v.t, E.charTypeLiteral) && (v.v === 10 || v.v === 13))) {
								T || (T = E.isPrimitiveType(v) ? v.t.name.indexOf("char") >= 0 ? String.fromCharCode(v.v) : v.t.name === "bool" ? v.v ? "1" : "0" : v.v.toString() : E.isStringType(v) ? E.getStringFromCharArray(v) : E.raiseException("<< operator in ostream cannot accept " + E.makeTypeString(v.t)));
								for (let w = 0, U = this.config.setw - T.length; w < U; w++) T = m + T;
								delete this.active.setw;
							}
						}
						return T != null ? E.makeCharArrayFromString(T) : v;
					}
				}), h.v.f(L.manipulators.config), L.manipulators.active[h.v.name] = h.v.f, L;
			};
			p.regOperator(f, t, "<<", [i], t);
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
			}]), t = p.getTypeSignature(i);
			p.types[t].father = "object";
			const $ = function(F, l, u) {
				const f = l.v.members.x.v + u.v;
				return F.val(F.intTypeLiteral, f, !1);
			};
			return p.regFunc($, i, "plusX", [p.intTypeLiteral], p.intTypeLiteral);
		} };
	})), require_launcher = __commonJSMin(((e) => {
		Object.defineProperty(e, "__esModule", { value: !0 });
		const r = require_rt(), p = require_interpreter(), i = require_ast(), t = require_preprocessor(), $ = require_debugger(), F = require_PEGUtil(), l = {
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
			let v, T = L.toString();
			const m = {
				stdio: {
					drain() {
						const oe = T;
						return T = null, oe;
					},
					write(oe) {
						process.stdout.write(oe);
					}
				},
				includes: this.includes,
				unsigned_overflow: "error"
			};
			r.mergeConfig(m, h);
			const w = new r.CRuntime(m);
			E = E.toString();
			const U = E;
			E = t.parse(w, E);
			const G = new $.default(E, U), q = F.parse(i, E);
			if (q.error != null) throw new Error(`ERROR: Parsing Failure:
` + F.errorMessage(q.error, !0));
			const Y = new p.Interpreter(w).run(q.ast, E);
			for (; v = Y.next(), !v.done;);
			const J = w.getFunc("global", "main", [])(w, null);
			if (m.debug) return G.start(w, J), G;
			{
				const oe = Date.now();
				for (; v = J.next(), !v.done;) if (m.maxTimeout && Date.now() - oe > m.maxTimeout) throw new Error("Time limit exceeded.");
				return v.value.v;
			}
		}
		e.default = {
			includes: l,
			run: f
		};
	})), import_launcher = __toESM(require_launcher(), 1);
	function createOutput(e) {
		let p = 0, i = 0, t = "", $ = !1;
		const F = () => {
			t && e({
				type: "output",
				text: t,
				error: $
			}), t = "", i = Date.now();
		};
		return {
			write(l, u = !1) {
				if (p >= 2e5) return;
				u !== $ && (F(), $ = u);
				const f = l.slice(0, 2e5 - p);
				p += f.length, t += f, p >= 2e5 && (t += `
[Output is too long; the rest is not shown.]
`), (p >= 2e5 || t.length > 8192 || Date.now() - i > 60) && F();
			},
			end(l) {
				F(), e({
					type: "exit",
					code: l
				});
			}
		};
	}
	const toRunnableC = (e) => e.replace(/^[ \t]*#[ \t]*include[ \t]*<stdbool\.h>.*$/gm, "").replace(/(\w\s*)\(\s*void\s*\)/g, "$1()").replace(/\bputs\s*\(([^;\n]*)\)\s*;/g, "printf(\"%s\\n\", $1);").replace(/"(?:\\.|[^"\\\n])*"/g, (r) => r.replace(/%([-+ 0#]*\d*(?:\.\d+)?)(?:ll|l|h|z)([dius])/g, (p, i, t) => `%${i}${t === "i" ? "d" : t}`).replace(/%([-+ 0#]*\d*(?:\.\d+)?)l([fge])/g, "%$1$2")).replace(/[^\x00-\x7f]/g, (r) => `~u${r.charCodeAt(0).toString(16).padStart(4, "0")}~`), fromRunnableC = (e) => e.replace(/~u([0-9a-f]{4})~/g, (r, p) => String.fromCharCode(parseInt(p, 16))), { run, includes } = import_launcher.default.default ?? import_launcher.default;
	function trace(e, r) {
		const p = [];
		let i = "", t = "done", $ = "";
		try {
			const F = run.call({ includes }, toRunnableC(e), r, {
				stdio: { write: (u) => {
					i += fromRunnableC(u);
				} },
				unsigned_overflow: "warn",
				debug: !0
			});
			F.setCondition("goesBack", (u, f) => u?.sLine === f.sLine && f.sOffset < u.sOffset), F.enableCondition("goesBack");
			const l = (u) => {
				const f = [
					u,
					"",
					F.variable().filter((E) => E.type && !E.name.startsWith("__")).map((E) => [E.name, fromRunnableC(String(E.value)).replace(/\bNaN\b/g, "?").slice(0, 120)]).slice(0, 14),
					i.length
				];
				JSON.stringify(f) !== JSON.stringify(p.at(-1)) && p.push(f);
			};
			for (; F.continue() === !1;) {
				if (p.length >= 300) {
					t = "limit";
					break;
				}
				const u = F.nextNode();
				u?.sLine > 0 && l(u.sLine);
			}
			t === "done" && p.push([
				0,
				"",
				p.at(-1)?.[2] ?? [],
				i.length
			]);
		} catch (F) {
			t = "error", $ = String(F?.message ?? F);
		}
		return JSON.stringify({
			steps: p,
			output: i.slice(0, 4e3),
			end: t,
			error: $
		});
	}
	self.onmessage = ({ data: e }) => {
		const r = createOutput((p) => self.postMessage(p));
		try {
			if (e.trace) return r.write(trace(e.code, e.input)), r.end(0);
			const p = run.call({ includes }, toRunnableC(e.code), e.input, {
				stdio: { write: (i) => r.write(fromRunnableC(i)) },
				unsigned_overflow: "warn"
			});
			r.end(p ?? 0);
		} catch (p) {
			r.write(`${fromRunnableC(String(p?.message ?? p))}
`, !0), r.end(1);
		}
	}, self.postMessage({ type: "ready" });
})();
