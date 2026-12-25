(function() {
	var xa = class {
		constructor() {
			this.listeners = [], this.unexpectedErrorHandler = function(e) {
				setTimeout(() => {
					throw e.stack ? An.isErrorNoTelemetry(e) ? new An(e.message + `

` + e.stack) : /* @__PURE__ */ new Error(e.message + `

` + e.stack) : e;
				}, 0);
			};
		}
		emit(e) {
			this.listeners.forEach((t) => {
				t(e);
			});
		}
		onUnexpectedError(e) {
			this.unexpectedErrorHandler(e), this.emit(e);
		}
		onUnexpectedExternalError(e) {
			this.unexpectedErrorHandler(e);
		}
	};
	const Ea = new xa();
	function Ze(e) {
		Aa(e) || Ea.onUnexpectedError(e);
	}
	function Cn(e) {
		if (e instanceof Error) {
			const { name: t, message: n, cause: r } = e;
			return {
				$isError: !0,
				name: t,
				message: n,
				stack: e.stacktrace || e.stack,
				noTelemetry: An.isErrorNoTelemetry(e),
				cause: r ? Cn(r) : void 0,
				code: e.code
			};
		}
		return e;
	}
	const Ca = "Canceled";
	function Aa(e) {
		return e instanceof Nt ? !0 : e instanceof Error && e.name === "Canceled" && e.message === "Canceled";
	}
	var Nt = class extends Error {
		constructor() {
			super(Ca), this.name = this.message;
		}
	}, An = class Ir extends Error {
		constructor(t) {
			super(t), this.name = "CodeExpectedError";
		}
		static fromError(t) {
			if (t instanceof Ir) return t;
			const n = new Ir();
			return n.message = t.message, n.stack = t.stack, n;
		}
		static isErrorNoTelemetry(t) {
			return t.name === "CodeExpectedError";
		}
	}, K = class ca extends Error {
		constructor(t) {
			super(t || "An unexpected bug occurred."), Object.setPrototypeOf(this, ca.prototype);
		}
	};
	function Ma(e, t = "Unreachable") {
		throw new Error(t);
	}
	function ka(e, t = "unexpected state") {
		if (!e) throw typeof t == "string" ? new K(`Assertion Failed: ${t}`) : t;
	}
	function Rt(e) {
		e() || (e(), Ze(new K("Assertion Failed")));
	}
	function Mn(e, t) {
		let n = 0;
		for (; n < e.length - 1;) {
			const r = e[n], s = e[n + 1];
			if (!t(r, s)) return !1;
			n++;
		}
		return !0;
	}
	function Ta(e) {
		return typeof e == "string";
	}
	function Pa(e) {
		return !!e && typeof e[Symbol.iterator] == "function";
	}
	var Jt;
	(function(e) {
		function t(_) {
			return !!_ && typeof _ == "object" && typeof _[Symbol.iterator] == "function";
		}
		e.is = t;
		const n = Object.freeze([]);
		function r() {
			return n;
		}
		e.empty = r;
		function* s(_) {
			yield _;
		}
		e.single = s;
		function i(_) {
			return t(_) ? _ : s(_);
		}
		e.wrap = i;
		function o(_) {
			return _ ?? n;
		}
		e.from = o;
		function* l(_) {
			for (let S = _.length - 1; S >= 0; S--) yield _[S];
		}
		e.reverse = l;
		function u(_) {
			return !_ || _[Symbol.iterator]().next().done === !0;
		}
		e.isEmpty = u;
		function c(_) {
			return _[Symbol.iterator]().next().value;
		}
		e.first = c;
		function h(_, S) {
			let M = 0;
			for (const $ of _) if (S($, M++)) return !0;
			return !1;
		}
		e.some = h;
		function m(_, S) {
			let M = 0;
			for (const $ of _) if (!S($, M++)) return !1;
			return !0;
		}
		e.every = m;
		function g(_, S) {
			for (const M of _) if (S(M)) return M;
		}
		e.find = g;
		function* f(_, S) {
			for (const M of _) S(M) && (yield M);
		}
		e.filter = f;
		function* d(_, S) {
			let M = 0;
			for (const $ of _) yield S($, M++);
		}
		e.map = d;
		function* p(_, S) {
			let M = 0;
			for (const $ of _) yield* S($, M++);
		}
		e.flatMap = p;
		function* y(..._) {
			for (const S of _) Pa(S) ? yield* S : yield S;
		}
		e.concat = y;
		function v(_, S, M) {
			let $ = M;
			for (const A of _) $ = S($, A);
			return $;
		}
		e.reduce = v;
		function L(_) {
			let S = 0;
			for (const M of _) S++;
			return S;
		}
		e.length = L;
		function* b(_, S, M = _.length) {
			for (S < -_.length && (S = 0), S < 0 && (S += _.length), M < 0 ? M += _.length : M > _.length && (M = _.length); S < M; S++) yield _[S];
		}
		e.slice = b;
		function x(_, S = Number.POSITIVE_INFINITY) {
			const M = [];
			if (S === 0) return [M, _];
			const $ = _[Symbol.iterator]();
			for (let A = 0; A < S; A++) {
				const re = $.next();
				if (re.done) return [M, e.empty()];
				M.push(re.value);
			}
			return [M, { [Symbol.iterator]() {
				return $;
			} }];
		}
		e.consume = x;
		async function N(_) {
			const S = [];
			for await (const M of _) S.push(M);
			return S;
		}
		e.asyncToArray = N;
		async function R(_) {
			let S = [];
			for await (const M of _) S = S.concat(M);
			return S;
		}
		e.asyncToArrayFlat = R;
	})(Jt || (Jt = {}));
	var Gr, Xr;
	function Qr(e) {
		if (Jt.is(e)) {
			const t = [];
			for (const n of e) if (n) try {
				n.dispose();
			} catch (r) {
				t.push(r);
			}
			if (t.length === 1) throw t[0];
			if (t.length > 1) throw new AggregateError(t, "Encountered errors while disposing of store");
			return Array.isArray(e) ? [] : e;
		} else if (e) return e.dispose(), e;
	}
	function Da(...e) {
		return Ke(() => Qr(e));
	}
	var Ia = class {
		constructor(e) {
			this._isDisposed = !1, this._fn = e;
		}
		dispose() {
			if (!this._isDisposed) {
				if (!this._fn) throw new Error("Unbound disposable context: Need to use an arrow function to preserve the value of this");
				this._isDisposed = !0, this._fn();
			}
		}
	};
	function Ke(e) {
		return new Ia(e);
	}
	var St = class ha {
		constructor() {
			this._toDispose = /* @__PURE__ */ new Set(), this._isDisposed = !1;
		}
		dispose() {
			this._isDisposed || (this._isDisposed = !0, this.clear());
		}
		get isDisposed() {
			return this._isDisposed;
		}
		clear() {
			if (this._toDispose.size !== 0) try {
				Qr(this._toDispose);
			} finally {
				this._toDispose.clear();
			}
		}
		add(t) {
			if (!t || t === Ve.None) return t;
			if (t === this) throw new Error("Cannot register a disposable on itself!");
			return this._isDisposed ? ha.DISABLE_DISPOSED_WARNING || console.warn((/* @__PURE__ */ new Error("Trying to add a disposable to a DisposableStore that has already been disposed of. The added object will be leaked!")).stack) : this._toDispose.add(t), t;
		}
		delete(t) {
			if (t) {
				if (t === this) throw new Error("Cannot dispose a disposable on itself!");
				this._toDispose.delete(t), t.dispose();
			}
		}
	};
	Gr = St, Gr.DISABLE_DISPOSED_WARNING = !1;
	var Ve = class {
		constructor() {
			this._store = new St(), this._store;
		}
		dispose() {
			this._store.dispose();
		}
		_register(e) {
			if (e === this) throw new Error("Cannot register a disposable on itself!");
			return this._store.add(e);
		}
	};
	Xr = Ve, Xr.None = Object.freeze({ dispose() {} });
	var kn, X = class Fr {
		constructor(t) {
			this.element = t, this.next = Fr.Undefined, this.prev = Fr.Undefined;
		}
	};
	kn = X, kn.Undefined = new kn(void 0);
	var Fa = class {
		constructor() {
			this._first = X.Undefined, this._last = X.Undefined, this._size = 0;
		}
		get size() {
			return this._size;
		}
		isEmpty() {
			return this._first === X.Undefined;
		}
		clear() {
			let e = this._first;
			for (; e !== X.Undefined;) {
				const t = e.next;
				e.prev = X.Undefined, e.next = X.Undefined, e = t;
			}
			this._first = X.Undefined, this._last = X.Undefined, this._size = 0;
		}
		unshift(e) {
			return this._insert(e, !1);
		}
		push(e) {
			return this._insert(e, !0);
		}
		_insert(e, t) {
			const n = new X(e);
			if (this._first === X.Undefined) this._first = n, this._last = n;
			else if (t) {
				const s = this._last;
				this._last = n, n.prev = s, s.next = n;
			} else {
				const s = this._first;
				this._first = n, n.next = s, s.prev = n;
			}
			this._size += 1;
			let r = !1;
			return () => {
				r || (r = !0, this._remove(n));
			};
		}
		shift() {
			if (this._first !== X.Undefined) {
				const e = this._first.element;
				return this._remove(this._first), e;
			}
		}
		pop() {
			if (this._last !== X.Undefined) {
				const e = this._last.element;
				return this._remove(this._last), e;
			}
		}
		_remove(e) {
			if (e.prev !== X.Undefined && e.next !== X.Undefined) {
				const t = e.prev;
				t.next = e.next, e.next.prev = t;
			} else e.prev === X.Undefined && e.next === X.Undefined ? (this._first = X.Undefined, this._last = X.Undefined) : e.next === X.Undefined ? (this._last = this._last.prev, this._last.next = X.Undefined) : e.prev === X.Undefined && (this._first = this._first.next, this._first.prev = X.Undefined);
			this._size -= 1;
		}
		*[Symbol.iterator]() {
			let e = this._first;
			for (; e !== X.Undefined;) yield e.element, e = e.next;
		}
	};
	function qa() {
		return globalThis._VSCODE_NLS_MESSAGES;
	}
	function Yr() {
		return globalThis._VSCODE_NLS_LANGUAGE;
	}
	const Ba = Yr() === "pseudo" || typeof document < "u" && document.location && typeof document.location.hash == "string" && document.location.hash.indexOf("pseudo=true") >= 0;
	function Jr(e, t) {
		let n;
		return t.length === 0 ? n = e : n = e.replace(/\{(\d+)\}/g, (r, s) => {
			const i = t[parseInt(s, 10)];
			let o = r;
			return typeof i == "string" ? o = i : (typeof i == "number" || typeof i == "boolean" || i === void 0 || i === null) && (o = String(i)), o;
		}), Ba && (n = "［" + n.replace(/[aouei]/g, "$&$&") + "］"), n;
	}
	function F(e, t, ...n) {
		return Jr(typeof e == "number" ? Va(e, t) : t, n);
	}
	function Va(e, t) {
		const n = qa()?.[e];
		if (typeof n != "string") {
			if (typeof t == "string") return t;
			throw new Error(`!!! NLS MISSING: ${e} !!!`);
		}
		return n;
	}
	let Zt = !1, Kt = !1, en = !1, Zr = !1, _e;
	const Se = globalThis;
	let ue;
	typeof Se.vscode < "u" && typeof Se.vscode.process < "u" ? ue = Se.vscode.process : typeof process < "u" && typeof process?.versions?.node == "string" && (ue = process);
	const za = typeof ue?.versions?.electron == "string" && ue?.type === "renderer";
	if (typeof ue == "object") {
		Zt = ue.platform === "win32", Kt = ue.platform === "darwin", en = ue.platform === "linux", en && ue.env.SNAP && ue.env.SNAP_REVISION, ue.env.CI || ue.env.BUILD_ARTIFACTSTAGINGDIRECTORY || ue.env.GITHUB_WORKSPACE;
		const e = ue.env.VSCODE_NLS_CONFIG;
		if (e) try {
			const t = JSON.parse(e);
			t.userLocale, t.osLocale, t.regionalLocale ?? t.osLocale, t.resolvedLanguage, t.languagePack?.translationsConfigFile;
		} catch {}
	} else typeof navigator == "object" && !za ? (_e = navigator.userAgent, Zt = _e.indexOf("Windows") >= 0, Kt = _e.indexOf("Macintosh") >= 0, (_e.indexOf("Macintosh") >= 0 || _e.indexOf("iPad") >= 0 || _e.indexOf("iPhone") >= 0) && navigator.maxTouchPoints && navigator.maxTouchPoints, en = _e.indexOf("Linux") >= 0, _e.indexOf("CrOS"), _e?.indexOf("Mobi"), Zr = !0, Yr(), navigator.language.toLowerCase()) : console.error("Unable to resolve platform.");
	const xt = Zt, Oa = Kt;
	Zr && typeof Se.importScripts == "function" && Se.origin;
	const pe = _e, ja = typeof Se.postMessage == "function" && !Se.importScripts;
	(() => {
		if (ja) {
			const e = [];
			Se.addEventListener("message", (n) => {
				if (n.data && n.data.vscodeScheduleAsyncWork) for (let r = 0, s = e.length; r < s; r++) {
					const i = e[r];
					if (i.id === n.data.vscodeScheduleAsyncWork) {
						e.splice(r, 1), i.callback();
						return;
					}
				}
			});
			let t = 0;
			return (n) => {
				const r = ++t;
				e.push({
					id: r,
					callback: n
				}), Se.postMessage({ vscodeScheduleAsyncWork: r }, "*");
			};
		}
		return (e) => setTimeout(e);
	})();
	const Xa = !!(pe && pe.indexOf("Chrome") >= 0);
	pe && pe.indexOf("Firefox");
	!Xa && pe && pe.indexOf("Safari");
	pe && pe.indexOf("Edg/");
	pe && pe.indexOf("Android");
	pe && pe.indexOf("Electron");
	let et;
	const Dn = globalThis.vscode;
	if (typeof Dn < "u" && typeof Dn.process < "u") {
		const e = Dn.process;
		et = {
			get platform() {
				return e.platform;
			},
			get arch() {
				return e.arch;
			},
			get env() {
				return e.env;
			},
			cwd() {
				return e.cwd();
			}
		};
	} else typeof process < "u" && typeof process?.versions?.node == "string" ? et = {
		get platform() {
			return process.platform;
		},
		get arch() {
			return process.arch;
		},
		get env() {
			return {};
		},
		cwd() {
			return {}.VSCODE_CWD || process.cwd();
		}
	} : et = {
		get platform() {
			return xt ? "win32" : Oa ? "darwin" : "linux";
		},
		get arch() {},
		get env() {
			return {};
		},
		cwd() {
			return "/";
		}
	};
	const tn = et.cwd, Kr = et.env, Qa = et.platform, Ya = globalThis.performance.now.bind(globalThis.performance);
	var es = class ma {
		static create(t) {
			return new ma(t);
		}
		constructor(t) {
			this._now = t === !1 ? Date.now : Ya, this._startTime = this._now(), this._stopTime = -1;
		}
		stop() {
			this._stopTime = this._now();
		}
		reset() {
			this._startTime = this._now(), this._stopTime = -1;
		}
		elapsed() {
			return this._stopTime !== -1 ? this._stopTime - this._startTime : this._now() - this._startTime;
		}
	}, In;
	const Ja = 100, ts = 6e4;
	function ns() {
		return !!Kr.VSCODE_DEV;
	}
	var Et;
	(function(e) {
		e.None = () => Ve.None;
		function t(k, E, T) {
			return g(k, () => {}, 0, void 0, E ?? !0, void 0, T);
		}
		e.defer = t;
		function n(k) {
			return (E, T = null, P) => {
				let D = !1, q;
				return q = k((U) => {
					if (!D) return q ? q.dispose() : D = !0, E.call(T, U);
				}, null, P), D && q.dispose(), q;
			};
		}
		e.once = n;
		function r(k, E) {
			return e.once(e.filter(k, E));
		}
		e.onceIf = r;
		function s(k, E, T) {
			return h((P, D = null, q) => k((U) => P.call(D, E(U)), null, q), T);
		}
		e.map = s;
		function i(k, E, T) {
			return h((P, D = null, q) => k((U) => {
				E(U), P.call(D, U);
			}, null, q), T);
		}
		e.forEach = i;
		function o(k, E, T) {
			return h((P, D = null, q) => k((U) => E(U) && P.call(D, U), null, q), T);
		}
		e.filter = o;
		function l(k) {
			return k;
		}
		e.signal = l;
		function u(...k) {
			return (E, T = null, P) => m(Da(...k.map((D) => D((q) => E.call(T, q)))), P);
		}
		e.any = u;
		function c(k, E, T, P) {
			let D = T;
			return s(k, (q) => (D = E(D, q), D), P);
		}
		e.reduce = c;
		function h(k, E) {
			let T;
			const P = new ve({
				onWillAddFirstListener() {
					T = k(P.fire, P);
				},
				onDidRemoveLastListener() {
					T?.dispose();
				}
			});
			return E?.add(P), P.event;
		}
		function m(k, E) {
			return E instanceof Array ? E.push(k) : E && E.add(k), k;
		}
		function g(k, E, T = 100, P = !1, D = !1, q, U) {
			let se = Ve.None, G, oe, ie = 0, te;
			const vt = new ve({
				leakWarningThreshold: q,
				onWillAddFirstListener() {
					se = k((Ru) => {
						ie++, G = E(G, Ru), P && !oe && (vt.fire(G), G = void 0), te = () => {
							const Su = G;
							G = void 0, oe = void 0, (!P || ie > 1) && vt.fire(Su), ie = 0;
						}, typeof T == "number" ? (oe && clearTimeout(oe), oe = setTimeout(te, T)) : oe === void 0 && (oe = null, queueMicrotask(te));
					});
				},
				onWillRemoveListener() {
					D && ie > 0 && te?.();
				},
				onDidRemoveLastListener() {
					te = void 0, se.dispose();
				}
			});
			return U?.add(vt), vt.event;
		}
		e.debounce = g;
		function f(k, E = 0, T, P) {
			return e.debounce(k, (D, q) => D ? (D.push(q), D) : [q], E, void 0, T ?? !0, void 0, P);
		}
		e.accumulate = f;
		function d(k, E, T = 100, P = !0, D = !0, q, U) {
			let se, G, oe, ie = 0;
			const te = new ve({
				leakWarningThreshold: q,
				onWillAddFirstListener() {
					se = k((vt) => {
						ie++, G = E(G, vt), oe === void 0 && (P && (te.fire(G), G = void 0, ie = 0), typeof T == "number" ? oe = setTimeout(() => {
							D && ie > 0 && te.fire(G), G = void 0, oe = void 0, ie = 0;
						}, T) : (oe = 0, queueMicrotask(() => {
							D && ie > 0 && te.fire(G), G = void 0, oe = void 0, ie = 0;
						})));
					});
				},
				onDidRemoveLastListener() {
					se.dispose();
				}
			});
			return U?.add(te), te.event;
		}
		e.throttle = d;
		function p(k, E = (P, D) => P === D, T) {
			let P = !0, D;
			return o(k, (q) => {
				const U = P || !E(q, D);
				return P = !1, D = q, U;
			}, T);
		}
		e.latch = p;
		function y(k, E, T) {
			return [e.filter(k, E, T), e.filter(k, (P) => !E(P), T)];
		}
		e.split = y;
		function v(k, E, T = !1, P = [], D) {
			let q = P.slice(), U;
			ns() && (U = {
				stack: ss.create(),
				timerId: setTimeout(() => {
					q && q.length > 0 && U && !U.warned && (U.warned = !0, console.warn(`[Event.buffer][${E}] potential LEAK detected: ${q.length} events buffered for ${ts / 1e3}s without being consumed. Buffered here:`), U.stack.print());
				}, ts),
				warned: !1
			}, D && D.add(Ke(() => clearTimeout(U.timerId))));
			const se = () => {
				U && clearTimeout(U.timerId);
			};
			let G = k((te) => {
				q ? (q.push(te), ns() && U && !U.warned && q.length >= Ja && (U.warned = !0, console.warn(`[Event.buffer][${E}] potential LEAK detected: ${q.length} events buffered without being consumed. Buffered here:`), U.stack.print())) : ie.fire(te);
			});
			D && D.add(G);
			const oe = () => {
				q?.forEach((te) => ie.fire(te)), q = null, se();
			}, ie = new ve({
				onWillAddFirstListener() {
					G || (G = k((te) => ie.fire(te)), D && D.add(G));
				},
				onDidAddFirstListener() {
					q && (T ? setTimeout(oe) : oe());
				},
				onDidRemoveLastListener() {
					G && G.dispose(), G = null, se();
				}
			});
			return D && D.add(ie), ie.event;
		}
		e.buffer = v;
		function L(k, E) {
			return (P, D, q) => {
				const U = E(new x());
				return k(function(se) {
					const G = U.evaluate(se);
					G !== b && P.call(D, G);
				}, void 0, q);
			};
		}
		e.chain = L;
		const b = Symbol("HaltChainable");
		class x {
			constructor() {
				this.steps = [];
			}
			map(E) {
				return this.steps.push(E), this;
			}
			forEach(E) {
				return this.steps.push((T) => (E(T), T)), this;
			}
			filter(E) {
				return this.steps.push((T) => E(T) ? T : b), this;
			}
			reduce(E, T) {
				let P = T;
				return this.steps.push((D) => (P = E(P, D), P)), this;
			}
			latch(E = (T, P) => T === P) {
				let T = !0, P;
				return this.steps.push((D) => {
					const q = T || !E(D, P);
					return T = !1, P = D, q ? D : b;
				}), this;
			}
			evaluate(E) {
				for (const T of this.steps) if (E = T(E), E === b) break;
				return E;
			}
		}
		function N(k, E, T = (P) => P) {
			const P = (...se) => U.fire(T(...se)), D = () => k.on(E, P), q = () => k.removeListener(E, P), U = new ve({
				onWillAddFirstListener: D,
				onDidRemoveLastListener: q
			});
			return U.event;
		}
		e.fromNodeEventEmitter = N;
		function R(k, E, T = (P) => P) {
			const P = (...se) => U.fire(T(...se)), D = () => k.addEventListener(E, P), q = () => k.removeEventListener(E, P), U = new ve({
				onWillAddFirstListener: D,
				onDidRemoveLastListener: q
			});
			return U.event;
		}
		e.fromDOMEventEmitter = R;
		function _(k, E) {
			let T, P;
			const D = new Promise((q) => {
				P = n(k)(q), qn(P, E), T = () => {
					as(P, E);
				};
			});
			return D.cancel = T, E && D.finally(() => as(P, E)), D;
		}
		e.toPromise = _;
		function S(k, E) {
			return k((T) => E.fire(T));
		}
		e.forward = S;
		function M(k, E, T) {
			return E(T), k((P) => E(P));
		}
		e.runAndSubscribe = M;
		class $ {
			constructor(E, T) {
				this._observable = E, this._counter = 0, this._hasChanged = !1;
				const P = {
					onWillAddFirstListener: () => {
						E.addObserver(this), this._observable.reportChanges();
					},
					onDidRemoveLastListener: () => {
						E.removeObserver(this);
					}
				};
				this.emitter = new ve(P), T && T.add(this.emitter);
			}
			beginUpdate(E) {
				this._counter++;
			}
			handlePossibleChange(E) {}
			handleChange(E, T) {
				this._hasChanged = !0;
			}
			endUpdate(E) {
				this._counter--, this._counter === 0 && (this._observable.reportChanges(), this._hasChanged && (this._hasChanged = !1, this.emitter.fire(this._observable.get())));
			}
		}
		function A(k, E) {
			return new $(k, E).emitter.event;
		}
		e.fromObservable = A;
		function re(k) {
			return (E, T, P) => {
				let D = 0, q = !1;
				const U = {
					beginUpdate() {
						D++;
					},
					endUpdate() {
						D--, D === 0 && (k.reportChanges(), q && (q = !1, E.call(T)));
					},
					handlePossibleChange() {},
					handleChange() {
						q = !0;
					}
				};
				k.addObserver(U), k.reportChanges();
				const se = { dispose() {
					k.removeObserver(U);
				} };
				return qn(se, P), se;
			};
		}
		e.fromObservableLight = re;
	})(Et || (Et = {}));
	var rs = class qr {
		constructor(t) {
			this.listenerCount = 0, this.invocationCount = 0, this.elapsedOverall = 0, this.durations = [], this.name = `${t}_${qr._idPool++}`, qr.all.add(this);
		}
		start(t) {
			this._stopWatch = new es(), this.listenerCount = t;
		}
		stop() {
			if (this._stopWatch) {
				const t = this._stopWatch.elapsed();
				this.durations.push(t), this.elapsedOverall += t, this.invocationCount += 1, this._stopWatch = void 0;
			}
		}
	};
	In = rs, In.all = /* @__PURE__ */ new Set(), In._idPool = 0;
	let Za = -1, Ka = 1;
	function eo() {
		return (Ka++).toString(16).padStart(3, "0");
	}
	var to = class {
		constructor(e, t, n = eo()) {
			this._errorHandler = e, this.threshold = t, this.name = n, this._warnCountdown = 0;
		}
		dispose() {
			this._stacks?.clear();
		}
		check(e, t) {
			const n = this.threshold;
			if (n <= 0 || t < n) return;
			this._stacks || (this._stacks = /* @__PURE__ */ new Map());
			const r = e.value, s = this._stacks.get(r) || 0;
			if (this._stacks.set(r, s + 1), this._warnCountdown -= 1, this._warnCountdown <= 0) {
				this._warnCountdown = n * .5;
				const [i, o] = this.getMostFrequentStack(), l = /^[0-9a-f]+$/i.test(this.name) ? void 0 : this.name, u = `[${this.name}] potential listener LEAK detected, having ${t} listeners already. MOST frequent listener (${o}):`;
				console.warn(u), console.warn(i);
				const h = new is(o / t > .3 ? "dominated" : "popular", u, i, t, l);
				this._errorHandler(h);
			}
			return () => {
				const i = this._stacks.get(r) || 0;
				i <= 1 ? this._stacks.delete(r) : this._stacks.set(r, i - 1);
			};
		}
		getMostFrequentStack() {
			if (!this._stacks) return;
			let e, t = 0;
			for (const [n, r] of this._stacks) (!e || t < r) && (e = [n, r], t = r);
			return e;
		}
	}, ss = class fa {
		static create() {
			return new fa((/* @__PURE__ */ new Error()).stack ?? "");
		}
		constructor(t) {
			this.value = t;
		}
		print() {
			console.warn(this.value.split(`
`).slice(2).join(`
`));
		}
	}, is = class ga extends Error {
		constructor(t, n, r, s, i) {
			super(i ? `[${i}] potential listener LEAK detected, ${t}` : `potential listener LEAK detected, ${t}`), this.name = "ListenerLeakError", this.kind = t, this.listenerCount = s, this.details = n, this.stack = r;
		}
		static is(t) {
			return t instanceof ga || t instanceof Error && typeof t.kind == "string" && typeof t.listenerCount == "number";
		}
	}, no = class extends is {
		constructor(e, t, n, r, s) {
			super(e, t, n, r, s), this.name = "ListenerRefusalError";
		}
	}, Fn = class {
		constructor(e) {
			this.value = e;
		}
	};
	const ro = 2;
	var ve = class {
		constructor(e) {
			this._size = 0, this._options = e, this._options?.leakWarningThreshold && (this._leakWarningThreshold = this._options?.leakWarningThreshold ?? Za, this._leakWarningName = this._options?.leakWarningName, this._leakWarningErrorHandler = this._options?.onListenerError ?? Ze), this._perfMon = this._options?._profName ? new rs(this._options._profName) : void 0, this._deliveryQueue = this._options?.deliveryQueue;
		}
		_getLeakageMonitor() {
			if (!(this._leakWarningThreshold === void 0 || this._leakWarningErrorHandler === void 0)) return this._leakageMon ?? (this._leakageMon = new to(this._leakWarningErrorHandler, this._leakWarningThreshold, this._leakWarningName));
		}
		dispose() {
			this._disposed || (this._disposed = !0, this._deliveryQueue?.current === this && this._deliveryQueue.reset(), this._listeners && (this._listeners = void 0, this._size = 0), this._options?.onDidRemoveLastListener?.(), this._leakageMon?.dispose());
		}
		get event() {
			return this._event ?? (this._event = (e, t, n) => {
				if (this._leakWarningThreshold !== void 0 && this._size > this._leakWarningThreshold ** 2) {
					const o = this._getLeakageMonitor();
					if (o) {
						const l = `[${o.name}] REFUSES to accept new listeners because it exceeded its threshold by far (${this._size} vs ${o.threshold})`;
						console.warn(l);
						const u = o.getMostFrequentStack() ?? ["UNKNOWN stack", -1], h = new no(u[1] / this._size > .3 ? "dominated" : "popular", `${l}. HINT: Stack shows most frequent listener (${u[1]}-times)`, u[0], this._size, this._options?.leakWarningName);
						return (this._options?.onListenerError || Ze)(h), Ve.None;
					}
				}
				if (this._disposed) return Ve.None;
				t && (e = e.bind(t));
				const r = new Fn(e);
				let s;
				if (this._leakWarningThreshold !== void 0 && this._size >= Math.ceil(this._leakWarningThreshold * .2)) {
					const o = this._getLeakageMonitor();
					o && this._size + 1 >= o.threshold && (r.stack = ss.create(), s = o.check(r.stack, this._size + 1));
				}
				this._listeners ? this._listeners instanceof Fn ? (this._deliveryQueue ?? (this._deliveryQueue = new so()), this._listeners = [this._listeners, r]) : this._listeners.push(r) : (this._options?.onWillAddFirstListener?.(this), this._listeners = r, this._options?.onDidAddFirstListener?.(this)), this._options?.onDidAddListener?.(this), this._size++;
				const i = Ke(() => {
					s?.(), this._removeListener(r);
				});
				return qn(i, n), i;
			}), this._event;
		}
		_removeListener(e) {
			if (this._options?.onWillRemoveListener?.(this), !this._listeners) return;
			if (this._size === 1) {
				this._listeners = void 0, this._options?.onDidRemoveLastListener?.(this), this._size = 0;
				return;
			}
			const t = this._listeners, n = t.indexOf(e);
			if (n === -1) throw console.log("disposed?", this._disposed), console.log("size?", this._size), console.log("arr?", JSON.stringify(this._listeners)), /* @__PURE__ */ new Error("Attempted to dispose unknown listener");
			this._size--, t[n] = void 0;
			const r = this._deliveryQueue.current === this;
			if (this._size * ro <= t.length) {
				let s = 0;
				for (let i = 0; i < t.length; i++) t[i] ? t[s++] = t[i] : r && s < this._deliveryQueue.end && (this._deliveryQueue.end--, s < this._deliveryQueue.i && this._deliveryQueue.i--);
				t.length = s;
			}
		}
		_deliver(e, t) {
			if (!e) return;
			const n = this._options?.onListenerError || Ze;
			if (!n) {
				e.value(t);
				return;
			}
			try {
				e.value(t);
			} catch (r) {
				n(r);
			}
		}
		_deliverQueue(e) {
			const t = e.current._listeners;
			for (; e.i < e.end;) this._deliver(t[e.i++], e.value);
			e.reset();
		}
		fire(e) {
			if (this._deliveryQueue?.current && (this._deliverQueue(this._deliveryQueue), this._perfMon?.stop()), this._perfMon?.start(this._size), this._listeners) if (this._listeners instanceof Fn) this._deliver(this._listeners, e);
			else {
				const t = this._deliveryQueue;
				t.enqueue(this, e, this._listeners.length), this._deliverQueue(t);
			}
			this._perfMon?.stop();
		}
		hasListeners() {
			return this._size > 0;
		}
	}, so = class {
		constructor() {
			this.i = -1, this.end = 0;
		}
		enqueue(e, t, n) {
			this.i = 0, this.end = n, this.current = e, this.value = t;
		}
		reset() {
			this.i = this.end, this.current = void 0, this.value = void 0;
		}
	};
	function qn(e, t) {
		t instanceof St ? t.add(e) : Array.isArray(t) && t.push(e);
	}
	function as(e, t) {
		if (t instanceof St) t.delete(e);
		else if (Array.isArray(t)) {
			const n = t.indexOf(e);
			n !== -1 && t.splice(n, 1);
		}
		e.dispose();
	}
	function io(e) {
		return e;
	}
	var ao = class {
		constructor(e, t) {
			this.lastCache = void 0, this.lastArgKey = void 0, typeof e == "function" ? (this._fn = e, this._computeKey = io) : (this._fn = t, this._computeKey = e.getCacheKey);
		}
		get(e) {
			const t = this._computeKey(e);
			return this.lastArgKey !== t && (this.lastArgKey = t, this.lastCache = this._fn(e)), this.lastCache;
		}
	}, $e;
	(function(e) {
		e[e.Uninitialized = 0] = "Uninitialized", e[e.Running = 1] = "Running", e[e.Completed = 2] = "Completed";
	})($e || ($e = {}));
	var Bn = class {
		constructor(e) {
			this.executor = e, this._state = $e.Uninitialized;
		}
		get value() {
			if (this._state === $e.Uninitialized) {
				this._state = $e.Running;
				try {
					this._value = this.executor();
				} catch (e) {
					this._error = e;
				} finally {
					this._state = $e.Completed;
				}
			} else if (this._state === $e.Running) throw new Error("Cannot read the value of a lazy that is being initialized");
			if (this._error) throw this._error;
			return this._value;
		}
		get rawValue() {
			return this._value;
		}
	}, os, We, ls;
	function oo(e) {
		return e.replace(/[\\\{\}\*\+\?\|\^\$\.\[\]\(\)]/g, "\\$&");
	}
	function lo(e) {
		return e.source === "^" || e.source === "^$" || e.source === "$" || e.source === "^\\s*$" ? !1 : !!(e.exec("") && e.lastIndex === 0);
	}
	function uo(e) {
		return e.split(/\r\n|\r|\n/);
	}
	function co(e) {
		for (let t = 0, n = e.length; t < n; t++) {
			const r = e.charCodeAt(t);
			if (r !== 32 && r !== 9) return t;
		}
		return -1;
	}
	function ho(e, t = e.length - 1) {
		for (let n = t; n >= 0; n--) {
			const r = e.charCodeAt(n);
			if (r !== 32 && r !== 9) return n;
		}
		return -1;
	}
	function us(e) {
		return e >= 65 && e <= 90;
	}
	function Vn(e, t) {
		const n = Math.min(e.length, t.length);
		let r;
		for (r = 0; r < n; r++) if (e.charCodeAt(r) !== t.charCodeAt(r)) return r;
		return n;
	}
	function $n(e, t) {
		const n = Math.min(e.length, t.length);
		let r;
		const s = e.length - 1, i = t.length - 1;
		for (r = 0; r < n; r++) if (e.charCodeAt(s - r) !== t.charCodeAt(i - r)) return r;
		return n;
	}
	function xe(e) {
		return 55296 <= e && e <= 56319;
	}
	function tt(e) {
		return 56320 <= e && e <= 57343;
	}
	function Wn(e, t) {
		return (e - 55296 << 10) + (t - 56320) + 65536;
	}
	function mo(e, t, n) {
		const r = e.charCodeAt(n);
		if (xe(r) && n + 1 < t) {
			const s = e.charCodeAt(n + 1);
			if (tt(s)) return Wn(r, s);
		}
		return r;
	}
	const fo = /^[\t\n\r\x20-\x7E]*$/;
	function go(e) {
		return fo.test(e);
	}
	os = class Ot {
		static getInstance() {
			return Ot._INSTANCE || (Ot._INSTANCE = new Ot()), Ot._INSTANCE;
		}
		constructor() {
			this._data = wo();
		}
		getGraphemeBreakType(t) {
			if (t < 32) return t === 10 ? 3 : t === 13 ? 2 : 4;
			if (t < 127) return 0;
			const n = this._data, r = n.length / 3;
			let s = 1;
			for (; s <= r;) if (t < n[3 * s]) s = 2 * s;
			else if (t > n[3 * s + 1]) s = 2 * s + 1;
			else return n[3 * s + 2];
			return 0;
		}
	}, os._INSTANCE = null;
	function wo() {
		return JSON.parse("[0,0,0,51229,51255,12,44061,44087,12,127462,127487,6,7083,7085,5,47645,47671,12,54813,54839,12,128678,128678,14,3270,3270,5,9919,9923,14,45853,45879,12,49437,49463,12,53021,53047,12,71216,71218,7,128398,128399,14,129360,129374,14,2519,2519,5,4448,4519,9,9742,9742,14,12336,12336,14,44957,44983,12,46749,46775,12,48541,48567,12,50333,50359,12,52125,52151,12,53917,53943,12,69888,69890,5,73018,73018,5,127990,127990,14,128558,128559,14,128759,128760,14,129653,129655,14,2027,2035,5,2891,2892,7,3761,3761,5,6683,6683,5,8293,8293,4,9825,9826,14,9999,9999,14,43452,43453,5,44509,44535,12,45405,45431,12,46301,46327,12,47197,47223,12,48093,48119,12,48989,49015,12,49885,49911,12,50781,50807,12,51677,51703,12,52573,52599,12,53469,53495,12,54365,54391,12,65279,65279,4,70471,70472,7,72145,72147,7,119173,119179,5,127799,127818,14,128240,128244,14,128512,128512,14,128652,128652,14,128721,128722,14,129292,129292,14,129445,129450,14,129734,129743,14,1476,1477,5,2366,2368,7,2750,2752,7,3076,3076,5,3415,3415,5,4141,4144,5,6109,6109,5,6964,6964,5,7394,7400,5,9197,9198,14,9770,9770,14,9877,9877,14,9968,9969,14,10084,10084,14,43052,43052,5,43713,43713,5,44285,44311,12,44733,44759,12,45181,45207,12,45629,45655,12,46077,46103,12,46525,46551,12,46973,46999,12,47421,47447,12,47869,47895,12,48317,48343,12,48765,48791,12,49213,49239,12,49661,49687,12,50109,50135,12,50557,50583,12,51005,51031,12,51453,51479,12,51901,51927,12,52349,52375,12,52797,52823,12,53245,53271,12,53693,53719,12,54141,54167,12,54589,54615,12,55037,55063,12,69506,69509,5,70191,70193,5,70841,70841,7,71463,71467,5,72330,72342,5,94031,94031,5,123628,123631,5,127763,127765,14,127941,127941,14,128043,128062,14,128302,128317,14,128465,128467,14,128539,128539,14,128640,128640,14,128662,128662,14,128703,128703,14,128745,128745,14,129004,129007,14,129329,129330,14,129402,129402,14,129483,129483,14,129686,129704,14,130048,131069,14,173,173,4,1757,1757,1,2200,2207,5,2434,2435,7,2631,2632,5,2817,2817,5,3008,3008,5,3201,3201,5,3387,3388,5,3542,3542,5,3902,3903,7,4190,4192,5,6002,6003,5,6439,6440,5,6765,6770,7,7019,7027,5,7154,7155,7,8205,8205,13,8505,8505,14,9654,9654,14,9757,9757,14,9792,9792,14,9852,9853,14,9890,9894,14,9937,9937,14,9981,9981,14,10035,10036,14,11035,11036,14,42654,42655,5,43346,43347,7,43587,43587,5,44006,44007,7,44173,44199,12,44397,44423,12,44621,44647,12,44845,44871,12,45069,45095,12,45293,45319,12,45517,45543,12,45741,45767,12,45965,45991,12,46189,46215,12,46413,46439,12,46637,46663,12,46861,46887,12,47085,47111,12,47309,47335,12,47533,47559,12,47757,47783,12,47981,48007,12,48205,48231,12,48429,48455,12,48653,48679,12,48877,48903,12,49101,49127,12,49325,49351,12,49549,49575,12,49773,49799,12,49997,50023,12,50221,50247,12,50445,50471,12,50669,50695,12,50893,50919,12,51117,51143,12,51341,51367,12,51565,51591,12,51789,51815,12,52013,52039,12,52237,52263,12,52461,52487,12,52685,52711,12,52909,52935,12,53133,53159,12,53357,53383,12,53581,53607,12,53805,53831,12,54029,54055,12,54253,54279,12,54477,54503,12,54701,54727,12,54925,54951,12,55149,55175,12,68101,68102,5,69762,69762,7,70067,70069,7,70371,70378,5,70720,70721,7,71087,71087,5,71341,71341,5,71995,71996,5,72249,72249,7,72850,72871,5,73109,73109,5,118576,118598,5,121505,121519,5,127245,127247,14,127568,127569,14,127777,127777,14,127872,127891,14,127956,127967,14,128015,128016,14,128110,128172,14,128259,128259,14,128367,128368,14,128424,128424,14,128488,128488,14,128530,128532,14,128550,128551,14,128566,128566,14,128647,128647,14,128656,128656,14,128667,128673,14,128691,128693,14,128715,128715,14,128728,128732,14,128752,128752,14,128765,128767,14,129096,129103,14,129311,129311,14,129344,129349,14,129394,129394,14,129413,129425,14,129466,129471,14,129511,129535,14,129664,129666,14,129719,129722,14,129760,129767,14,917536,917631,5,13,13,2,1160,1161,5,1564,1564,4,1807,1807,1,2085,2087,5,2307,2307,7,2382,2383,7,2497,2500,5,2563,2563,7,2677,2677,5,2763,2764,7,2879,2879,5,2914,2915,5,3021,3021,5,3142,3144,5,3263,3263,5,3285,3286,5,3398,3400,7,3530,3530,5,3633,3633,5,3864,3865,5,3974,3975,5,4155,4156,7,4229,4230,5,5909,5909,7,6078,6085,7,6277,6278,5,6451,6456,7,6744,6750,5,6846,6846,5,6972,6972,5,7074,7077,5,7146,7148,7,7222,7223,5,7416,7417,5,8234,8238,4,8417,8417,5,9000,9000,14,9203,9203,14,9730,9731,14,9748,9749,14,9762,9763,14,9776,9783,14,9800,9811,14,9831,9831,14,9872,9873,14,9882,9882,14,9900,9903,14,9929,9933,14,9941,9960,14,9974,9974,14,9989,9989,14,10006,10006,14,10062,10062,14,10160,10160,14,11647,11647,5,12953,12953,14,43019,43019,5,43232,43249,5,43443,43443,5,43567,43568,7,43696,43696,5,43765,43765,7,44013,44013,5,44117,44143,12,44229,44255,12,44341,44367,12,44453,44479,12,44565,44591,12,44677,44703,12,44789,44815,12,44901,44927,12,45013,45039,12,45125,45151,12,45237,45263,12,45349,45375,12,45461,45487,12,45573,45599,12,45685,45711,12,45797,45823,12,45909,45935,12,46021,46047,12,46133,46159,12,46245,46271,12,46357,46383,12,46469,46495,12,46581,46607,12,46693,46719,12,46805,46831,12,46917,46943,12,47029,47055,12,47141,47167,12,47253,47279,12,47365,47391,12,47477,47503,12,47589,47615,12,47701,47727,12,47813,47839,12,47925,47951,12,48037,48063,12,48149,48175,12,48261,48287,12,48373,48399,12,48485,48511,12,48597,48623,12,48709,48735,12,48821,48847,12,48933,48959,12,49045,49071,12,49157,49183,12,49269,49295,12,49381,49407,12,49493,49519,12,49605,49631,12,49717,49743,12,49829,49855,12,49941,49967,12,50053,50079,12,50165,50191,12,50277,50303,12,50389,50415,12,50501,50527,12,50613,50639,12,50725,50751,12,50837,50863,12,50949,50975,12,51061,51087,12,51173,51199,12,51285,51311,12,51397,51423,12,51509,51535,12,51621,51647,12,51733,51759,12,51845,51871,12,51957,51983,12,52069,52095,12,52181,52207,12,52293,52319,12,52405,52431,12,52517,52543,12,52629,52655,12,52741,52767,12,52853,52879,12,52965,52991,12,53077,53103,12,53189,53215,12,53301,53327,12,53413,53439,12,53525,53551,12,53637,53663,12,53749,53775,12,53861,53887,12,53973,53999,12,54085,54111,12,54197,54223,12,54309,54335,12,54421,54447,12,54533,54559,12,54645,54671,12,54757,54783,12,54869,54895,12,54981,55007,12,55093,55119,12,55243,55291,10,66045,66045,5,68325,68326,5,69688,69702,5,69817,69818,5,69957,69958,7,70089,70092,5,70198,70199,5,70462,70462,5,70502,70508,5,70750,70750,5,70846,70846,7,71100,71101,5,71230,71230,7,71351,71351,5,71737,71738,5,72000,72000,7,72160,72160,5,72273,72278,5,72752,72758,5,72882,72883,5,73031,73031,5,73461,73462,7,94192,94193,7,119149,119149,7,121403,121452,5,122915,122916,5,126980,126980,14,127358,127359,14,127535,127535,14,127759,127759,14,127771,127771,14,127792,127793,14,127825,127867,14,127897,127899,14,127945,127945,14,127985,127986,14,128000,128007,14,128021,128021,14,128066,128100,14,128184,128235,14,128249,128252,14,128266,128276,14,128335,128335,14,128379,128390,14,128407,128419,14,128444,128444,14,128481,128481,14,128499,128499,14,128526,128526,14,128536,128536,14,128543,128543,14,128556,128556,14,128564,128564,14,128577,128580,14,128643,128645,14,128649,128649,14,128654,128654,14,128660,128660,14,128664,128664,14,128675,128675,14,128686,128689,14,128695,128696,14,128705,128709,14,128717,128719,14,128725,128725,14,128736,128741,14,128747,128748,14,128755,128755,14,128762,128762,14,128981,128991,14,129009,129023,14,129160,129167,14,129296,129304,14,129320,129327,14,129340,129342,14,129356,129356,14,129388,129392,14,129399,129400,14,129404,129407,14,129432,129442,14,129454,129455,14,129473,129474,14,129485,129487,14,129648,129651,14,129659,129660,14,129671,129679,14,129709,129711,14,129728,129730,14,129751,129753,14,129776,129782,14,917505,917505,4,917760,917999,5,10,10,3,127,159,4,768,879,5,1471,1471,5,1536,1541,1,1648,1648,5,1767,1768,5,1840,1866,5,2070,2073,5,2137,2139,5,2274,2274,1,2363,2363,7,2377,2380,7,2402,2403,5,2494,2494,5,2507,2508,7,2558,2558,5,2622,2624,7,2641,2641,5,2691,2691,7,2759,2760,5,2786,2787,5,2876,2876,5,2881,2884,5,2901,2902,5,3006,3006,5,3014,3016,7,3072,3072,5,3134,3136,5,3157,3158,5,3260,3260,5,3266,3266,5,3274,3275,7,3328,3329,5,3391,3392,7,3405,3405,5,3457,3457,5,3536,3537,7,3551,3551,5,3636,3642,5,3764,3772,5,3895,3895,5,3967,3967,7,3993,4028,5,4146,4151,5,4182,4183,7,4226,4226,5,4253,4253,5,4957,4959,5,5940,5940,7,6070,6070,7,6087,6088,7,6158,6158,4,6432,6434,5,6448,6449,7,6679,6680,5,6742,6742,5,6754,6754,5,6783,6783,5,6912,6915,5,6966,6970,5,6978,6978,5,7042,7042,7,7080,7081,5,7143,7143,7,7150,7150,7,7212,7219,5,7380,7392,5,7412,7412,5,8203,8203,4,8232,8232,4,8265,8265,14,8400,8412,5,8421,8432,5,8617,8618,14,9167,9167,14,9200,9200,14,9410,9410,14,9723,9726,14,9733,9733,14,9745,9745,14,9752,9752,14,9760,9760,14,9766,9766,14,9774,9774,14,9786,9786,14,9794,9794,14,9823,9823,14,9828,9828,14,9833,9850,14,9855,9855,14,9875,9875,14,9880,9880,14,9885,9887,14,9896,9897,14,9906,9916,14,9926,9927,14,9935,9935,14,9939,9939,14,9962,9962,14,9972,9972,14,9978,9978,14,9986,9986,14,9997,9997,14,10002,10002,14,10017,10017,14,10055,10055,14,10071,10071,14,10133,10135,14,10548,10549,14,11093,11093,14,12330,12333,5,12441,12442,5,42608,42610,5,43010,43010,5,43045,43046,5,43188,43203,7,43302,43309,5,43392,43394,5,43446,43449,5,43493,43493,5,43571,43572,7,43597,43597,7,43703,43704,5,43756,43757,5,44003,44004,7,44009,44010,7,44033,44059,12,44089,44115,12,44145,44171,12,44201,44227,12,44257,44283,12,44313,44339,12,44369,44395,12,44425,44451,12,44481,44507,12,44537,44563,12,44593,44619,12,44649,44675,12,44705,44731,12,44761,44787,12,44817,44843,12,44873,44899,12,44929,44955,12,44985,45011,12,45041,45067,12,45097,45123,12,45153,45179,12,45209,45235,12,45265,45291,12,45321,45347,12,45377,45403,12,45433,45459,12,45489,45515,12,45545,45571,12,45601,45627,12,45657,45683,12,45713,45739,12,45769,45795,12,45825,45851,12,45881,45907,12,45937,45963,12,45993,46019,12,46049,46075,12,46105,46131,12,46161,46187,12,46217,46243,12,46273,46299,12,46329,46355,12,46385,46411,12,46441,46467,12,46497,46523,12,46553,46579,12,46609,46635,12,46665,46691,12,46721,46747,12,46777,46803,12,46833,46859,12,46889,46915,12,46945,46971,12,47001,47027,12,47057,47083,12,47113,47139,12,47169,47195,12,47225,47251,12,47281,47307,12,47337,47363,12,47393,47419,12,47449,47475,12,47505,47531,12,47561,47587,12,47617,47643,12,47673,47699,12,47729,47755,12,47785,47811,12,47841,47867,12,47897,47923,12,47953,47979,12,48009,48035,12,48065,48091,12,48121,48147,12,48177,48203,12,48233,48259,12,48289,48315,12,48345,48371,12,48401,48427,12,48457,48483,12,48513,48539,12,48569,48595,12,48625,48651,12,48681,48707,12,48737,48763,12,48793,48819,12,48849,48875,12,48905,48931,12,48961,48987,12,49017,49043,12,49073,49099,12,49129,49155,12,49185,49211,12,49241,49267,12,49297,49323,12,49353,49379,12,49409,49435,12,49465,49491,12,49521,49547,12,49577,49603,12,49633,49659,12,49689,49715,12,49745,49771,12,49801,49827,12,49857,49883,12,49913,49939,12,49969,49995,12,50025,50051,12,50081,50107,12,50137,50163,12,50193,50219,12,50249,50275,12,50305,50331,12,50361,50387,12,50417,50443,12,50473,50499,12,50529,50555,12,50585,50611,12,50641,50667,12,50697,50723,12,50753,50779,12,50809,50835,12,50865,50891,12,50921,50947,12,50977,51003,12,51033,51059,12,51089,51115,12,51145,51171,12,51201,51227,12,51257,51283,12,51313,51339,12,51369,51395,12,51425,51451,12,51481,51507,12,51537,51563,12,51593,51619,12,51649,51675,12,51705,51731,12,51761,51787,12,51817,51843,12,51873,51899,12,51929,51955,12,51985,52011,12,52041,52067,12,52097,52123,12,52153,52179,12,52209,52235,12,52265,52291,12,52321,52347,12,52377,52403,12,52433,52459,12,52489,52515,12,52545,52571,12,52601,52627,12,52657,52683,12,52713,52739,12,52769,52795,12,52825,52851,12,52881,52907,12,52937,52963,12,52993,53019,12,53049,53075,12,53105,53131,12,53161,53187,12,53217,53243,12,53273,53299,12,53329,53355,12,53385,53411,12,53441,53467,12,53497,53523,12,53553,53579,12,53609,53635,12,53665,53691,12,53721,53747,12,53777,53803,12,53833,53859,12,53889,53915,12,53945,53971,12,54001,54027,12,54057,54083,12,54113,54139,12,54169,54195,12,54225,54251,12,54281,54307,12,54337,54363,12,54393,54419,12,54449,54475,12,54505,54531,12,54561,54587,12,54617,54643,12,54673,54699,12,54729,54755,12,54785,54811,12,54841,54867,12,54897,54923,12,54953,54979,12,55009,55035,12,55065,55091,12,55121,55147,12,55177,55203,12,65024,65039,5,65520,65528,4,66422,66426,5,68152,68154,5,69291,69292,5,69633,69633,5,69747,69748,5,69811,69814,5,69826,69826,5,69932,69932,7,70016,70017,5,70079,70080,7,70095,70095,5,70196,70196,5,70367,70367,5,70402,70403,7,70464,70464,5,70487,70487,5,70709,70711,7,70725,70725,7,70833,70834,7,70843,70844,7,70849,70849,7,71090,71093,5,71103,71104,5,71227,71228,7,71339,71339,5,71344,71349,5,71458,71461,5,71727,71735,5,71985,71989,7,71998,71998,5,72002,72002,7,72154,72155,5,72193,72202,5,72251,72254,5,72281,72283,5,72344,72345,5,72766,72766,7,72874,72880,5,72885,72886,5,73023,73029,5,73104,73105,5,73111,73111,5,92912,92916,5,94095,94098,5,113824,113827,4,119142,119142,7,119155,119162,4,119362,119364,5,121476,121476,5,122888,122904,5,123184,123190,5,125252,125258,5,127183,127183,14,127340,127343,14,127377,127386,14,127491,127503,14,127548,127551,14,127744,127756,14,127761,127761,14,127769,127769,14,127773,127774,14,127780,127788,14,127796,127797,14,127820,127823,14,127869,127869,14,127894,127895,14,127902,127903,14,127943,127943,14,127947,127950,14,127972,127972,14,127988,127988,14,127992,127994,14,128009,128011,14,128019,128019,14,128023,128041,14,128064,128064,14,128102,128107,14,128174,128181,14,128238,128238,14,128246,128247,14,128254,128254,14,128264,128264,14,128278,128299,14,128329,128330,14,128348,128359,14,128371,128377,14,128392,128393,14,128401,128404,14,128421,128421,14,128433,128434,14,128450,128452,14,128476,128478,14,128483,128483,14,128495,128495,14,128506,128506,14,128519,128520,14,128528,128528,14,128534,128534,14,128538,128538,14,128540,128542,14,128544,128549,14,128552,128555,14,128557,128557,14,128560,128563,14,128565,128565,14,128567,128576,14,128581,128591,14,128641,128642,14,128646,128646,14,128648,128648,14,128650,128651,14,128653,128653,14,128655,128655,14,128657,128659,14,128661,128661,14,128663,128663,14,128665,128666,14,128674,128674,14,128676,128677,14,128679,128685,14,128690,128690,14,128694,128694,14,128697,128702,14,128704,128704,14,128710,128714,14,128716,128716,14,128720,128720,14,128723,128724,14,128726,128727,14,128733,128735,14,128742,128744,14,128746,128746,14,128749,128751,14,128753,128754,14,128756,128758,14,128761,128761,14,128763,128764,14,128884,128895,14,128992,129003,14,129008,129008,14,129036,129039,14,129114,129119,14,129198,129279,14,129293,129295,14,129305,129310,14,129312,129319,14,129328,129328,14,129331,129338,14,129343,129343,14,129351,129355,14,129357,129359,14,129375,129387,14,129393,129393,14,129395,129398,14,129401,129401,14,129403,129403,14,129408,129412,14,129426,129431,14,129443,129444,14,129451,129453,14,129456,129465,14,129472,129472,14,129475,129482,14,129484,129484,14,129488,129510,14,129536,129647,14,129652,129652,14,129656,129658,14,129661,129663,14,129667,129670,14,129680,129685,14,129705,129708,14,129712,129718,14,129723,129727,14,129731,129733,14,129744,129750,14,129754,129759,14,129768,129775,14,129783,129791,14,917504,917504,4,917506,917535,4,917632,917759,4,918000,921599,4,0,9,4,11,12,4,14,31,4,169,169,14,174,174,14,1155,1159,5,1425,1469,5,1473,1474,5,1479,1479,5,1552,1562,5,1611,1631,5,1750,1756,5,1759,1764,5,1770,1773,5,1809,1809,5,1958,1968,5,2045,2045,5,2075,2083,5,2089,2093,5,2192,2193,1,2250,2273,5,2275,2306,5,2362,2362,5,2364,2364,5,2369,2376,5,2381,2381,5,2385,2391,5,2433,2433,5,2492,2492,5,2495,2496,7,2503,2504,7,2509,2509,5,2530,2531,5,2561,2562,5,2620,2620,5,2625,2626,5,2635,2637,5,2672,2673,5,2689,2690,5,2748,2748,5,2753,2757,5,2761,2761,7,2765,2765,5,2810,2815,5,2818,2819,7,2878,2878,5,2880,2880,7,2887,2888,7,2893,2893,5,2903,2903,5,2946,2946,5,3007,3007,7,3009,3010,7,3018,3020,7,3031,3031,5,3073,3075,7,3132,3132,5,3137,3140,7,3146,3149,5,3170,3171,5,3202,3203,7,3262,3262,7,3264,3265,7,3267,3268,7,3271,3272,7,3276,3277,5,3298,3299,5,3330,3331,7,3390,3390,5,3393,3396,5,3402,3404,7,3406,3406,1,3426,3427,5,3458,3459,7,3535,3535,5,3538,3540,5,3544,3550,7,3570,3571,7,3635,3635,7,3655,3662,5,3763,3763,7,3784,3789,5,3893,3893,5,3897,3897,5,3953,3966,5,3968,3972,5,3981,3991,5,4038,4038,5,4145,4145,7,4153,4154,5,4157,4158,5,4184,4185,5,4209,4212,5,4228,4228,7,4237,4237,5,4352,4447,8,4520,4607,10,5906,5908,5,5938,5939,5,5970,5971,5,6068,6069,5,6071,6077,5,6086,6086,5,6089,6099,5,6155,6157,5,6159,6159,5,6313,6313,5,6435,6438,7,6441,6443,7,6450,6450,5,6457,6459,5,6681,6682,7,6741,6741,7,6743,6743,7,6752,6752,5,6757,6764,5,6771,6780,5,6832,6845,5,6847,6862,5,6916,6916,7,6965,6965,5,6971,6971,7,6973,6977,7,6979,6980,7,7040,7041,5,7073,7073,7,7078,7079,7,7082,7082,7,7142,7142,5,7144,7145,5,7149,7149,5,7151,7153,5,7204,7211,7,7220,7221,7,7376,7378,5,7393,7393,7,7405,7405,5,7415,7415,7,7616,7679,5,8204,8204,5,8206,8207,4,8233,8233,4,8252,8252,14,8288,8292,4,8294,8303,4,8413,8416,5,8418,8420,5,8482,8482,14,8596,8601,14,8986,8987,14,9096,9096,14,9193,9196,14,9199,9199,14,9201,9202,14,9208,9210,14,9642,9643,14,9664,9664,14,9728,9729,14,9732,9732,14,9735,9741,14,9743,9744,14,9746,9746,14,9750,9751,14,9753,9756,14,9758,9759,14,9761,9761,14,9764,9765,14,9767,9769,14,9771,9773,14,9775,9775,14,9784,9785,14,9787,9791,14,9793,9793,14,9795,9799,14,9812,9822,14,9824,9824,14,9827,9827,14,9829,9830,14,9832,9832,14,9851,9851,14,9854,9854,14,9856,9861,14,9874,9874,14,9876,9876,14,9878,9879,14,9881,9881,14,9883,9884,14,9888,9889,14,9895,9895,14,9898,9899,14,9904,9905,14,9917,9918,14,9924,9925,14,9928,9928,14,9934,9934,14,9936,9936,14,9938,9938,14,9940,9940,14,9961,9961,14,9963,9967,14,9970,9971,14,9973,9973,14,9975,9977,14,9979,9980,14,9982,9985,14,9987,9988,14,9992,9996,14,9998,9998,14,10000,10001,14,10004,10004,14,10013,10013,14,10024,10024,14,10052,10052,14,10060,10060,14,10067,10069,14,10083,10083,14,10085,10087,14,10145,10145,14,10175,10175,14,11013,11015,14,11088,11088,14,11503,11505,5,11744,11775,5,12334,12335,5,12349,12349,14,12951,12951,14,42607,42607,5,42612,42621,5,42736,42737,5,43014,43014,5,43043,43044,7,43047,43047,7,43136,43137,7,43204,43205,5,43263,43263,5,43335,43345,5,43360,43388,8,43395,43395,7,43444,43445,7,43450,43451,7,43454,43456,7,43561,43566,5,43569,43570,5,43573,43574,5,43596,43596,5,43644,43644,5,43698,43700,5,43710,43711,5,43755,43755,7,43758,43759,7,43766,43766,5,44005,44005,5,44008,44008,5,44012,44012,7,44032,44032,11,44060,44060,11,44088,44088,11,44116,44116,11,44144,44144,11,44172,44172,11,44200,44200,11,44228,44228,11,44256,44256,11,44284,44284,11,44312,44312,11,44340,44340,11,44368,44368,11,44396,44396,11,44424,44424,11,44452,44452,11,44480,44480,11,44508,44508,11,44536,44536,11,44564,44564,11,44592,44592,11,44620,44620,11,44648,44648,11,44676,44676,11,44704,44704,11,44732,44732,11,44760,44760,11,44788,44788,11,44816,44816,11,44844,44844,11,44872,44872,11,44900,44900,11,44928,44928,11,44956,44956,11,44984,44984,11,45012,45012,11,45040,45040,11,45068,45068,11,45096,45096,11,45124,45124,11,45152,45152,11,45180,45180,11,45208,45208,11,45236,45236,11,45264,45264,11,45292,45292,11,45320,45320,11,45348,45348,11,45376,45376,11,45404,45404,11,45432,45432,11,45460,45460,11,45488,45488,11,45516,45516,11,45544,45544,11,45572,45572,11,45600,45600,11,45628,45628,11,45656,45656,11,45684,45684,11,45712,45712,11,45740,45740,11,45768,45768,11,45796,45796,11,45824,45824,11,45852,45852,11,45880,45880,11,45908,45908,11,45936,45936,11,45964,45964,11,45992,45992,11,46020,46020,11,46048,46048,11,46076,46076,11,46104,46104,11,46132,46132,11,46160,46160,11,46188,46188,11,46216,46216,11,46244,46244,11,46272,46272,11,46300,46300,11,46328,46328,11,46356,46356,11,46384,46384,11,46412,46412,11,46440,46440,11,46468,46468,11,46496,46496,11,46524,46524,11,46552,46552,11,46580,46580,11,46608,46608,11,46636,46636,11,46664,46664,11,46692,46692,11,46720,46720,11,46748,46748,11,46776,46776,11,46804,46804,11,46832,46832,11,46860,46860,11,46888,46888,11,46916,46916,11,46944,46944,11,46972,46972,11,47000,47000,11,47028,47028,11,47056,47056,11,47084,47084,11,47112,47112,11,47140,47140,11,47168,47168,11,47196,47196,11,47224,47224,11,47252,47252,11,47280,47280,11,47308,47308,11,47336,47336,11,47364,47364,11,47392,47392,11,47420,47420,11,47448,47448,11,47476,47476,11,47504,47504,11,47532,47532,11,47560,47560,11,47588,47588,11,47616,47616,11,47644,47644,11,47672,47672,11,47700,47700,11,47728,47728,11,47756,47756,11,47784,47784,11,47812,47812,11,47840,47840,11,47868,47868,11,47896,47896,11,47924,47924,11,47952,47952,11,47980,47980,11,48008,48008,11,48036,48036,11,48064,48064,11,48092,48092,11,48120,48120,11,48148,48148,11,48176,48176,11,48204,48204,11,48232,48232,11,48260,48260,11,48288,48288,11,48316,48316,11,48344,48344,11,48372,48372,11,48400,48400,11,48428,48428,11,48456,48456,11,48484,48484,11,48512,48512,11,48540,48540,11,48568,48568,11,48596,48596,11,48624,48624,11,48652,48652,11,48680,48680,11,48708,48708,11,48736,48736,11,48764,48764,11,48792,48792,11,48820,48820,11,48848,48848,11,48876,48876,11,48904,48904,11,48932,48932,11,48960,48960,11,48988,48988,11,49016,49016,11,49044,49044,11,49072,49072,11,49100,49100,11,49128,49128,11,49156,49156,11,49184,49184,11,49212,49212,11,49240,49240,11,49268,49268,11,49296,49296,11,49324,49324,11,49352,49352,11,49380,49380,11,49408,49408,11,49436,49436,11,49464,49464,11,49492,49492,11,49520,49520,11,49548,49548,11,49576,49576,11,49604,49604,11,49632,49632,11,49660,49660,11,49688,49688,11,49716,49716,11,49744,49744,11,49772,49772,11,49800,49800,11,49828,49828,11,49856,49856,11,49884,49884,11,49912,49912,11,49940,49940,11,49968,49968,11,49996,49996,11,50024,50024,11,50052,50052,11,50080,50080,11,50108,50108,11,50136,50136,11,50164,50164,11,50192,50192,11,50220,50220,11,50248,50248,11,50276,50276,11,50304,50304,11,50332,50332,11,50360,50360,11,50388,50388,11,50416,50416,11,50444,50444,11,50472,50472,11,50500,50500,11,50528,50528,11,50556,50556,11,50584,50584,11,50612,50612,11,50640,50640,11,50668,50668,11,50696,50696,11,50724,50724,11,50752,50752,11,50780,50780,11,50808,50808,11,50836,50836,11,50864,50864,11,50892,50892,11,50920,50920,11,50948,50948,11,50976,50976,11,51004,51004,11,51032,51032,11,51060,51060,11,51088,51088,11,51116,51116,11,51144,51144,11,51172,51172,11,51200,51200,11,51228,51228,11,51256,51256,11,51284,51284,11,51312,51312,11,51340,51340,11,51368,51368,11,51396,51396,11,51424,51424,11,51452,51452,11,51480,51480,11,51508,51508,11,51536,51536,11,51564,51564,11,51592,51592,11,51620,51620,11,51648,51648,11,51676,51676,11,51704,51704,11,51732,51732,11,51760,51760,11,51788,51788,11,51816,51816,11,51844,51844,11,51872,51872,11,51900,51900,11,51928,51928,11,51956,51956,11,51984,51984,11,52012,52012,11,52040,52040,11,52068,52068,11,52096,52096,11,52124,52124,11,52152,52152,11,52180,52180,11,52208,52208,11,52236,52236,11,52264,52264,11,52292,52292,11,52320,52320,11,52348,52348,11,52376,52376,11,52404,52404,11,52432,52432,11,52460,52460,11,52488,52488,11,52516,52516,11,52544,52544,11,52572,52572,11,52600,52600,11,52628,52628,11,52656,52656,11,52684,52684,11,52712,52712,11,52740,52740,11,52768,52768,11,52796,52796,11,52824,52824,11,52852,52852,11,52880,52880,11,52908,52908,11,52936,52936,11,52964,52964,11,52992,52992,11,53020,53020,11,53048,53048,11,53076,53076,11,53104,53104,11,53132,53132,11,53160,53160,11,53188,53188,11,53216,53216,11,53244,53244,11,53272,53272,11,53300,53300,11,53328,53328,11,53356,53356,11,53384,53384,11,53412,53412,11,53440,53440,11,53468,53468,11,53496,53496,11,53524,53524,11,53552,53552,11,53580,53580,11,53608,53608,11,53636,53636,11,53664,53664,11,53692,53692,11,53720,53720,11,53748,53748,11,53776,53776,11,53804,53804,11,53832,53832,11,53860,53860,11,53888,53888,11,53916,53916,11,53944,53944,11,53972,53972,11,54000,54000,11,54028,54028,11,54056,54056,11,54084,54084,11,54112,54112,11,54140,54140,11,54168,54168,11,54196,54196,11,54224,54224,11,54252,54252,11,54280,54280,11,54308,54308,11,54336,54336,11,54364,54364,11,54392,54392,11,54420,54420,11,54448,54448,11,54476,54476,11,54504,54504,11,54532,54532,11,54560,54560,11,54588,54588,11,54616,54616,11,54644,54644,11,54672,54672,11,54700,54700,11,54728,54728,11,54756,54756,11,54784,54784,11,54812,54812,11,54840,54840,11,54868,54868,11,54896,54896,11,54924,54924,11,54952,54952,11,54980,54980,11,55008,55008,11,55036,55036,11,55064,55064,11,55092,55092,11,55120,55120,11,55148,55148,11,55176,55176,11,55216,55238,9,64286,64286,5,65056,65071,5,65438,65439,5,65529,65531,4,66272,66272,5,68097,68099,5,68108,68111,5,68159,68159,5,68900,68903,5,69446,69456,5,69632,69632,7,69634,69634,7,69744,69744,5,69759,69761,5,69808,69810,7,69815,69816,7,69821,69821,1,69837,69837,1,69927,69931,5,69933,69940,5,70003,70003,5,70018,70018,7,70070,70078,5,70082,70083,1,70094,70094,7,70188,70190,7,70194,70195,7,70197,70197,7,70206,70206,5,70368,70370,7,70400,70401,5,70459,70460,5,70463,70463,7,70465,70468,7,70475,70477,7,70498,70499,7,70512,70516,5,70712,70719,5,70722,70724,5,70726,70726,5,70832,70832,5,70835,70840,5,70842,70842,5,70845,70845,5,70847,70848,5,70850,70851,5,71088,71089,7,71096,71099,7,71102,71102,7,71132,71133,5,71219,71226,5,71229,71229,5,71231,71232,5,71340,71340,7,71342,71343,7,71350,71350,7,71453,71455,5,71462,71462,7,71724,71726,7,71736,71736,7,71984,71984,5,71991,71992,7,71997,71997,7,71999,71999,1,72001,72001,1,72003,72003,5,72148,72151,5,72156,72159,7,72164,72164,7,72243,72248,5,72250,72250,1,72263,72263,5,72279,72280,7,72324,72329,1,72343,72343,7,72751,72751,7,72760,72765,5,72767,72767,5,72873,72873,7,72881,72881,7,72884,72884,7,73009,73014,5,73020,73021,5,73030,73030,1,73098,73102,7,73107,73108,7,73110,73110,7,73459,73460,5,78896,78904,4,92976,92982,5,94033,94087,7,94180,94180,5,113821,113822,5,118528,118573,5,119141,119141,5,119143,119145,5,119150,119154,5,119163,119170,5,119210,119213,5,121344,121398,5,121461,121461,5,121499,121503,5,122880,122886,5,122907,122913,5,122918,122922,5,123566,123566,5,125136,125142,5,126976,126979,14,126981,127182,14,127184,127231,14,127279,127279,14,127344,127345,14,127374,127374,14,127405,127461,14,127489,127490,14,127514,127514,14,127538,127546,14,127561,127567,14,127570,127743,14,127757,127758,14,127760,127760,14,127762,127762,14,127766,127768,14,127770,127770,14,127772,127772,14,127775,127776,14,127778,127779,14,127789,127791,14,127794,127795,14,127798,127798,14,127819,127819,14,127824,127824,14,127868,127868,14,127870,127871,14,127892,127893,14,127896,127896,14,127900,127901,14,127904,127940,14,127942,127942,14,127944,127944,14,127946,127946,14,127951,127955,14,127968,127971,14,127973,127984,14,127987,127987,14,127989,127989,14,127991,127991,14,127995,127999,5,128008,128008,14,128012,128014,14,128017,128018,14,128020,128020,14,128022,128022,14,128042,128042,14,128063,128063,14,128065,128065,14,128101,128101,14,128108,128109,14,128173,128173,14,128182,128183,14,128236,128237,14,128239,128239,14,128245,128245,14,128248,128248,14,128253,128253,14,128255,128258,14,128260,128263,14,128265,128265,14,128277,128277,14,128300,128301,14,128326,128328,14,128331,128334,14,128336,128347,14,128360,128366,14,128369,128370,14,128378,128378,14,128391,128391,14,128394,128397,14,128400,128400,14,128405,128406,14,128420,128420,14,128422,128423,14,128425,128432,14,128435,128443,14,128445,128449,14,128453,128464,14,128468,128475,14,128479,128480,14,128482,128482,14,128484,128487,14,128489,128494,14,128496,128498,14,128500,128505,14,128507,128511,14,128513,128518,14,128521,128525,14,128527,128527,14,128529,128529,14,128533,128533,14,128535,128535,14,128537,128537,14]");
	}
	var nn = class Br {
		static getInstance(t) {
			return Br.cache.get(Array.from(t).join(","));
		}
		static getLocales() {
			return Br._locales.value;
		}
		constructor(t) {
			this.confusableDictionary = t;
		}
		isAmbiguous(t) {
			return this.confusableDictionary.has(t);
		}
		getPrimaryConfusable(t) {
			return this.confusableDictionary.get(t);
		}
		getConfusableCodePoints() {
			return new Set(this.confusableDictionary.keys());
		}
	};
	We = nn, We.ambiguousCharacterData = new Bn(() => JSON.parse("{\"_common\":[8232,32,8233,32,5760,32,8192,32,8193,32,8194,32,8195,32,8196,32,8197,32,8198,32,8200,32,8201,32,8202,32,8287,32,8199,32,8239,32,2042,95,65101,95,65102,95,65103,95,8208,45,8209,45,8210,45,65112,45,1748,45,8259,45,727,45,8722,45,10134,45,11450,45,1549,44,1643,44,184,44,42233,44,894,59,2307,58,2691,58,1417,58,1795,58,1796,58,5868,58,65072,58,6147,58,6153,58,8282,58,1475,58,760,58,42889,58,8758,58,720,58,42237,58,451,33,11601,33,660,63,577,63,2429,63,5038,63,42731,63,119149,46,8228,46,1793,46,1794,46,42510,46,68176,46,1632,46,1776,46,42232,46,1373,96,65287,96,8219,96,1523,96,8242,96,1370,96,8175,96,65344,96,900,96,8189,96,8125,96,8127,96,8190,96,697,96,884,96,712,96,714,96,715,96,756,96,699,96,701,96,700,96,702,96,42892,96,1497,96,2036,96,2037,96,5194,96,5836,96,94033,96,94034,96,65339,91,10088,40,10098,40,12308,40,64830,40,65341,93,10089,41,10099,41,12309,41,64831,41,10100,123,119060,123,10101,125,65342,94,8270,42,1645,42,8727,42,66335,42,5941,47,8257,47,8725,47,8260,47,9585,47,10187,47,10744,47,119354,47,12755,47,12339,47,11462,47,20031,47,12035,47,65340,92,65128,92,8726,92,10189,92,10741,92,10745,92,119311,92,119355,92,12756,92,20022,92,12034,92,42872,38,708,94,710,94,5869,43,10133,43,66203,43,8249,60,10094,60,706,60,119350,60,5176,60,5810,60,5120,61,11840,61,12448,61,42239,61,8250,62,10095,62,707,62,119351,62,5171,62,94015,62,8275,126,732,126,8128,126,8764,126,65372,124,65293,45,118002,50,120784,50,120794,50,120804,50,120814,50,120824,50,130034,50,42842,50,423,50,1000,50,42564,50,5311,50,42735,50,119302,51,118003,51,120785,51,120795,51,120805,51,120815,51,120825,51,130035,51,42923,51,540,51,439,51,42858,51,11468,51,1248,51,94011,51,71882,51,118004,52,120786,52,120796,52,120806,52,120816,52,120826,52,130036,52,5070,52,71855,52,118005,53,120787,53,120797,53,120807,53,120817,53,120827,53,130037,53,444,53,71867,53,118006,54,120788,54,120798,54,120808,54,120818,54,120828,54,130038,54,11474,54,5102,54,71893,54,119314,55,118007,55,120789,55,120799,55,120809,55,120819,55,120829,55,130039,55,66770,55,71878,55,2819,56,2538,56,2666,56,125131,56,118008,56,120790,56,120800,56,120810,56,120820,56,120830,56,130040,56,547,56,546,56,66330,56,2663,57,2920,57,2541,57,3437,57,118009,57,120791,57,120801,57,120811,57,120821,57,120831,57,130041,57,42862,57,11466,57,71884,57,71852,57,71894,57,9082,97,65345,97,119834,97,119886,97,119938,97,119990,97,120042,97,120094,97,120146,97,120198,97,120250,97,120302,97,120354,97,120406,97,120458,97,593,97,945,97,120514,97,120572,97,120630,97,120688,97,120746,97,65313,65,117974,65,119808,65,119860,65,119912,65,119964,65,120016,65,120068,65,120120,65,120172,65,120224,65,120276,65,120328,65,120380,65,120432,65,913,65,120488,65,120546,65,120604,65,120662,65,120720,65,5034,65,5573,65,42222,65,94016,65,66208,65,119835,98,119887,98,119939,98,119991,98,120043,98,120095,98,120147,98,120199,98,120251,98,120303,98,120355,98,120407,98,120459,98,388,98,5071,98,5234,98,5551,98,65314,66,8492,66,117975,66,119809,66,119861,66,119913,66,120017,66,120069,66,120121,66,120173,66,120225,66,120277,66,120329,66,120381,66,120433,66,42932,66,914,66,120489,66,120547,66,120605,66,120663,66,120721,66,5108,66,5623,66,42192,66,66178,66,66209,66,66305,66,65347,99,8573,99,119836,99,119888,99,119940,99,119992,99,120044,99,120096,99,120148,99,120200,99,120252,99,120304,99,120356,99,120408,99,120460,99,7428,99,1010,99,11429,99,43951,99,66621,99,128844,67,71913,67,71922,67,65315,67,8557,67,8450,67,8493,67,117976,67,119810,67,119862,67,119914,67,119966,67,120018,67,120174,67,120226,67,120278,67,120330,67,120382,67,120434,67,1017,67,11428,67,5087,67,42202,67,66210,67,66306,67,66581,67,66844,67,8574,100,8518,100,119837,100,119889,100,119941,100,119993,100,120045,100,120097,100,120149,100,120201,100,120253,100,120305,100,120357,100,120409,100,120461,100,1281,100,5095,100,5231,100,42194,100,8558,68,8517,68,117977,68,119811,68,119863,68,119915,68,119967,68,120019,68,120071,68,120123,68,120175,68,120227,68,120279,68,120331,68,120383,68,120435,68,5024,68,5598,68,5610,68,42195,68,8494,101,65349,101,8495,101,8519,101,119838,101,119890,101,119942,101,120046,101,120098,101,120150,101,120202,101,120254,101,120306,101,120358,101,120410,101,120462,101,43826,101,1213,101,8959,69,65317,69,8496,69,117978,69,119812,69,119864,69,119916,69,120020,69,120072,69,120124,69,120176,69,120228,69,120280,69,120332,69,120384,69,120436,69,917,69,120492,69,120550,69,120608,69,120666,69,120724,69,11577,69,5036,69,42224,69,71846,69,71854,69,66182,69,119839,102,119891,102,119943,102,119995,102,120047,102,120099,102,120151,102,120203,102,120255,102,120307,102,120359,102,120411,102,120463,102,43829,102,42905,102,383,102,7837,102,1412,102,119315,70,8497,70,117979,70,119813,70,119865,70,119917,70,120021,70,120073,70,120125,70,120177,70,120229,70,120281,70,120333,70,120385,70,120437,70,42904,70,988,70,120778,70,5556,70,42205,70,71874,70,71842,70,66183,70,66213,70,66853,70,65351,103,8458,103,119840,103,119892,103,119944,103,120048,103,120100,103,120152,103,120204,103,120256,103,120308,103,120360,103,120412,103,120464,103,609,103,7555,103,397,103,1409,103,117980,71,119814,71,119866,71,119918,71,119970,71,120022,71,120074,71,120126,71,120178,71,120230,71,120282,71,120334,71,120386,71,120438,71,1292,71,5056,71,5107,71,42198,71,65352,104,8462,104,119841,104,119945,104,119997,104,120049,104,120101,104,120153,104,120205,104,120257,104,120309,104,120361,104,120413,104,120465,104,1211,104,1392,104,5058,104,65320,72,8459,72,8460,72,8461,72,117981,72,119815,72,119867,72,119919,72,120023,72,120179,72,120231,72,120283,72,120335,72,120387,72,120439,72,919,72,120494,72,120552,72,120610,72,120668,72,120726,72,11406,72,5051,72,5500,72,42215,72,66255,72,731,105,9075,105,65353,105,8560,105,8505,105,8520,105,119842,105,119894,105,119946,105,119998,105,120050,105,120102,105,120154,105,120206,105,120258,105,120310,105,120362,105,120414,105,120466,105,120484,105,618,105,617,105,953,105,8126,105,890,105,120522,105,120580,105,120638,105,120696,105,120754,105,1110,105,42567,105,1231,105,43893,105,5029,105,71875,105,65354,106,8521,106,119843,106,119895,106,119947,106,119999,106,120051,106,120103,106,120155,106,120207,106,120259,106,120311,106,120363,106,120415,106,120467,106,1011,106,1112,106,65322,74,117983,74,119817,74,119869,74,119921,74,119973,74,120025,74,120077,74,120129,74,120181,74,120233,74,120285,74,120337,74,120389,74,120441,74,42930,74,895,74,1032,74,5035,74,5261,74,42201,74,119844,107,119896,107,119948,107,120000,107,120052,107,120104,107,120156,107,120208,107,120260,107,120312,107,120364,107,120416,107,120468,107,8490,75,65323,75,117984,75,119818,75,119870,75,119922,75,119974,75,120026,75,120078,75,120130,75,120182,75,120234,75,120286,75,120338,75,120390,75,120442,75,922,75,120497,75,120555,75,120613,75,120671,75,120729,75,11412,75,5094,75,5845,75,42199,75,66840,75,1472,108,8739,73,9213,73,65512,73,1633,108,1777,73,66336,108,125127,108,118001,108,120783,73,120793,73,120803,73,120813,73,120823,73,130033,73,65321,73,8544,73,8464,73,8465,73,117982,108,119816,73,119868,73,119920,73,120024,73,120128,73,120180,73,120232,73,120284,73,120336,73,120388,73,120440,73,65356,108,8572,73,8467,108,119845,108,119897,108,119949,108,120001,108,120053,108,120105,73,120157,73,120209,73,120261,73,120313,73,120365,73,120417,73,120469,73,448,73,120496,73,120554,73,120612,73,120670,73,120728,73,11410,73,1030,73,1216,73,1493,108,1503,108,1575,108,126464,108,126592,108,65166,108,65165,108,1994,108,11599,73,5825,73,42226,73,93992,73,66186,124,66313,124,119338,76,8556,76,8466,76,117985,76,119819,76,119871,76,119923,76,120027,76,120079,76,120131,76,120183,76,120235,76,120287,76,120339,76,120391,76,120443,76,11472,76,5086,76,5290,76,42209,76,93974,76,71843,76,71858,76,66587,76,66854,76,65325,77,8559,77,8499,77,117986,77,119820,77,119872,77,119924,77,120028,77,120080,77,120132,77,120184,77,120236,77,120288,77,120340,77,120392,77,120444,77,924,77,120499,77,120557,77,120615,77,120673,77,120731,77,1018,77,11416,77,5047,77,5616,77,5846,77,42207,77,66224,77,66321,77,119847,110,119899,110,119951,110,120003,110,120055,110,120107,110,120159,110,120211,110,120263,110,120315,110,120367,110,120419,110,120471,110,1400,110,1404,110,65326,78,8469,78,117987,78,119821,78,119873,78,119925,78,119977,78,120029,78,120081,78,120185,78,120237,78,120289,78,120341,78,120393,78,120445,78,925,78,120500,78,120558,78,120616,78,120674,78,120732,78,11418,78,42208,78,66835,78,3074,111,3202,111,3330,111,3458,111,2406,111,2662,111,2790,111,3046,111,3174,111,3302,111,3430,111,3664,111,3792,111,4160,111,1637,111,1781,111,65359,111,8500,111,119848,111,119900,111,119952,111,120056,111,120108,111,120160,111,120212,111,120264,111,120316,111,120368,111,120420,111,120472,111,7439,111,7441,111,43837,111,959,111,120528,111,120586,111,120644,111,120702,111,120760,111,963,111,120532,111,120590,111,120648,111,120706,111,120764,111,11423,111,4351,111,1413,111,1505,111,1607,111,126500,111,126564,111,126596,111,65259,111,65260,111,65258,111,65257,111,1726,111,64428,111,64429,111,64427,111,64426,111,1729,111,64424,111,64425,111,64423,111,64422,111,1749,111,3360,111,4125,111,66794,111,71880,111,71895,111,66604,111,1984,79,2534,79,2918,79,12295,79,70864,79,71904,79,118000,79,120782,79,120792,79,120802,79,120812,79,120822,79,130032,79,65327,79,117988,79,119822,79,119874,79,119926,79,119978,79,120030,79,120082,79,120134,79,120186,79,120238,79,120290,79,120342,79,120394,79,120446,79,927,79,120502,79,120560,79,120618,79,120676,79,120734,79,11422,79,1365,79,11604,79,4816,79,2848,79,66754,79,42227,79,71861,79,66194,79,66219,79,66564,79,66838,79,9076,112,65360,112,119849,112,119901,112,119953,112,120005,112,120057,112,120109,112,120161,112,120213,112,120265,112,120317,112,120369,112,120421,112,120473,112,961,112,120530,112,120544,112,120588,112,120602,112,120646,112,120660,112,120704,112,120718,112,120762,112,120776,112,11427,112,65328,80,8473,80,117989,80,119823,80,119875,80,119927,80,119979,80,120031,80,120083,80,120187,80,120239,80,120291,80,120343,80,120395,80,120447,80,929,80,120504,80,120562,80,120620,80,120678,80,120736,80,11426,80,5090,80,5229,80,42193,80,66197,80,119850,113,119902,113,119954,113,120006,113,120058,113,120110,113,120162,113,120214,113,120266,113,120318,113,120370,113,120422,113,120474,113,1307,113,1379,113,1382,113,8474,81,117990,81,119824,81,119876,81,119928,81,119980,81,120032,81,120084,81,120188,81,120240,81,120292,81,120344,81,120396,81,120448,81,11605,81,119851,114,119903,114,119955,114,120007,114,120059,114,120111,114,120163,114,120215,114,120267,114,120319,114,120371,114,120423,114,120475,114,43847,114,43848,114,7462,114,11397,114,43905,114,119318,82,8475,82,8476,82,8477,82,117991,82,119825,82,119877,82,119929,82,120033,82,120189,82,120241,82,120293,82,120345,82,120397,82,120449,82,422,82,5025,82,5074,82,66740,82,5511,82,42211,82,94005,82,65363,115,119852,115,119904,115,119956,115,120008,115,120060,115,120112,115,120164,115,120216,115,120268,115,120320,115,120372,115,120424,115,120476,115,42801,115,445,115,1109,115,43946,115,71873,115,66632,115,65331,83,117992,83,119826,83,119878,83,119930,83,119982,83,120034,83,120086,83,120138,83,120190,83,120242,83,120294,83,120346,83,120398,83,120450,83,1029,83,1359,83,5077,83,5082,83,42210,83,94010,83,66198,83,66592,83,119853,116,119905,116,119957,116,120009,116,120061,116,120113,116,120165,116,120217,116,120269,116,120321,116,120373,116,120425,116,120477,116,8868,84,10201,84,128872,84,65332,84,117993,84,119827,84,119879,84,119931,84,119983,84,120035,84,120087,84,120139,84,120191,84,120243,84,120295,84,120347,84,120399,84,120451,84,932,84,120507,84,120565,84,120623,84,120681,84,120739,84,11430,84,5026,84,42196,84,93962,84,71868,84,66199,84,66225,84,66325,84,119854,117,119906,117,119958,117,120010,117,120062,117,120114,117,120166,117,120218,117,120270,117,120322,117,120374,117,120426,117,120478,117,42911,117,7452,117,43854,117,43858,117,651,117,965,117,120534,117,120592,117,120650,117,120708,117,120766,117,1405,117,66806,117,71896,117,8746,85,8899,85,117994,85,119828,85,119880,85,119932,85,119984,85,120036,85,120088,85,120140,85,120192,85,120244,85,120296,85,120348,85,120400,85,120452,85,1357,85,4608,85,66766,85,5196,85,42228,85,94018,85,71864,85,8744,118,8897,118,65366,118,8564,118,119855,118,119907,118,119959,118,120011,118,120063,118,120115,118,120167,118,120219,118,120271,118,120323,118,120375,118,120427,118,120479,118,7456,118,957,118,120526,118,120584,118,120642,118,120700,118,120758,118,1141,118,1496,118,71430,118,43945,118,71872,118,119309,86,1639,86,1783,86,8548,86,117995,86,119829,86,119881,86,119933,86,119985,86,120037,86,120089,86,120141,86,120193,86,120245,86,120297,86,120349,86,120401,86,120453,86,1140,86,11576,86,5081,86,5167,86,42719,86,42214,86,93960,86,71840,86,66845,86,623,119,119856,119,119908,119,119960,119,120012,119,120064,119,120116,119,120168,119,120220,119,120272,119,120324,119,120376,119,120428,119,120480,119,7457,119,1121,119,1309,119,1377,119,71434,119,71438,119,71439,119,43907,119,71910,87,71919,87,117996,87,119830,87,119882,87,119934,87,119986,87,120038,87,120090,87,120142,87,120194,87,120246,87,120298,87,120350,87,120402,87,120454,87,1308,87,5043,87,5076,87,42218,87,5742,120,10539,120,10540,120,10799,120,65368,120,8569,120,119857,120,119909,120,119961,120,120013,120,120065,120,120117,120,120169,120,120221,120,120273,120,120325,120,120377,120,120429,120,120481,120,5441,120,5501,120,5741,88,9587,88,66338,88,71916,88,65336,88,8553,88,117997,88,119831,88,119883,88,119935,88,119987,88,120039,88,120091,88,120143,88,120195,88,120247,88,120299,88,120351,88,120403,88,120455,88,42931,88,935,88,120510,88,120568,88,120626,88,120684,88,120742,88,11436,88,11613,88,5815,88,42219,88,66192,88,66228,88,66327,88,66855,88,611,121,7564,121,65369,121,119858,121,119910,121,119962,121,120014,121,120066,121,120118,121,120170,121,120222,121,120274,121,120326,121,120378,121,120430,121,120482,121,655,121,7935,121,43866,121,947,121,8509,121,120516,121,120574,121,120632,121,120690,121,120748,121,1199,121,4327,121,71900,121,65337,89,117998,89,119832,89,119884,89,119936,89,119988,89,120040,89,120092,89,120144,89,120196,89,120248,89,120300,89,120352,89,120404,89,120456,89,933,89,978,89,120508,89,120566,89,120624,89,120682,89,120740,89,11432,89,1198,89,5033,89,5053,89,42220,89,94019,89,71844,89,66226,89,119859,122,119911,122,119963,122,120015,122,120067,122,120119,122,120171,122,120223,122,120275,122,120327,122,120379,122,120431,122,120483,122,7458,122,43923,122,71876,122,71909,90,66293,90,65338,90,8484,90,8488,90,117999,90,119833,90,119885,90,119937,90,119989,90,120041,90,120197,90,120249,90,120301,90,120353,90,120405,90,120457,90,918,90,120493,90,120551,90,120609,90,120667,90,120725,90,5059,90,42204,90,71849,90,65282,34,65283,35,65284,36,65285,37,65286,38,65290,42,65291,43,65294,46,65295,47,65296,48,65298,50,65299,51,65300,52,65301,53,65302,54,65303,55,65304,56,65305,57,65308,60,65309,61,65310,62,65312,64,65316,68,65318,70,65319,71,65324,76,65329,81,65330,82,65333,85,65334,86,65335,87,65343,95,65346,98,65348,100,65350,102,65355,107,65357,109,65358,110,65361,113,65362,114,65364,116,65365,117,65367,119,65370,122,65371,123,65373,125,119846,109],\"_default\":[160,32,8211,45,65374,126,8218,44,65306,58,65281,33,8216,96,8217,96,8245,96,180,96,12494,47,1047,51,1073,54,1072,97,1040,65,1068,98,1042,66,1089,99,1057,67,1077,101,1045,69,1053,72,305,105,1050,75,921,73,1052,77,1086,111,1054,79,1009,112,1088,112,1056,80,1075,114,1058,84,215,120,1093,120,1061,88,1091,121,1059,89,65288,40,65289,41,65292,44,65297,49,65307,59,65311,63],\"cs\":[65374,126,8218,44,65306,58,65281,33,8216,96,8245,96,180,96,12494,47,1047,51,1073,54,1072,97,1040,65,1068,98,1042,66,1089,99,1057,67,1077,101,1045,69,1053,72,305,105,1050,75,921,73,1052,77,1086,111,1054,79,1009,112,1088,112,1056,80,1075,114,1058,84,1093,120,1061,88,1091,121,1059,89,65288,40,65289,41,65292,44,65297,49,65307,59,65311,63],\"de\":[65374,126,65306,58,65281,33,8245,96,180,96,12494,47,1047,51,1073,54,1072,97,1040,65,1068,98,1042,66,1089,99,1057,67,1077,101,1045,69,1053,72,305,105,1050,75,921,73,1052,77,1086,111,1054,79,1009,112,1088,112,1056,80,1075,114,1058,84,1093,120,1061,88,1091,121,1059,89,65288,40,65289,41,65292,44,65297,49,65307,59,65311,63],\"es\":[8211,45,65374,126,8218,44,65306,58,65281,33,8245,96,180,96,12494,47,1047,51,1073,54,1072,97,1040,65,1068,98,1042,66,1089,99,1057,67,1077,101,1045,69,1053,72,305,105,1050,75,1052,77,1086,111,1054,79,1009,112,1088,112,1056,80,1075,114,1058,84,215,120,1093,120,1061,88,1091,121,1059,89,65288,40,65289,41,65292,44,65297,49,65307,59,65311,63],\"fr\":[65374,126,8218,44,65306,58,65281,33,8216,96,8245,96,12494,47,1047,51,1073,54,1072,97,1040,65,1068,98,1042,66,1089,99,1057,67,1077,101,1045,69,1053,72,305,105,1050,75,921,73,1052,77,1086,111,1054,79,1009,112,1088,112,1056,80,1075,114,1058,84,215,120,1093,120,1061,88,1091,121,1059,89,65288,40,65289,41,65292,44,65297,49,65307,59,65311,63],\"it\":[160,32,8211,45,65374,126,8218,44,65306,58,65281,33,8245,96,180,96,12494,47,1047,51,1073,54,1072,97,1040,65,1068,98,1042,66,1089,99,1057,67,1077,101,1045,69,1053,72,305,105,1050,75,921,73,1052,77,1086,111,1054,79,1009,112,1088,112,1056,80,1075,114,1058,84,215,120,1093,120,1061,88,1091,121,1059,89,65288,40,65289,41,65292,44,65297,49,65307,59,65311,63],\"ja\":[8211,45,8218,44,65281,33,8216,96,8245,96,180,96,1047,51,1073,54,1072,97,1040,65,1068,98,1042,66,1089,99,1057,67,1077,101,1045,69,1053,72,305,105,1050,75,921,73,1052,77,1086,111,1054,79,1009,112,1088,112,1056,80,1075,114,1058,84,215,120,1093,120,1061,88,1091,121,1059,89,65292,44,65297,49,65307,59],\"ko\":[8211,45,65374,126,8218,44,65306,58,65281,33,8245,96,180,96,12494,47,1047,51,1073,54,1072,97,1040,65,1068,98,1042,66,1089,99,1057,67,1077,101,1045,69,1053,72,305,105,1050,75,921,73,1052,77,1086,111,1054,79,1009,112,1088,112,1056,80,1075,114,1058,84,215,120,1093,120,1061,88,1091,121,1059,89,65288,40,65289,41,65292,44,65297,49,65307,59,65311,63],\"pl\":[65374,126,65306,58,65281,33,8216,96,8245,96,180,96,12494,47,1047,51,1073,54,1072,97,1040,65,1068,98,1042,66,1089,99,1057,67,1077,101,1045,69,1053,72,305,105,1050,75,921,73,1052,77,1086,111,1054,79,1009,112,1088,112,1056,80,1075,114,1058,84,215,120,1093,120,1061,88,1091,121,1059,89,65288,40,65289,41,65292,44,65297,49,65307,59,65311,63],\"pt-BR\":[65374,126,8218,44,65306,58,65281,33,8216,96,8245,96,180,96,12494,47,1047,51,1073,54,1072,97,1040,65,1068,98,1042,66,1089,99,1057,67,1077,101,1045,69,1053,72,305,105,1050,75,921,73,1052,77,1086,111,1054,79,1009,112,1088,112,1056,80,1075,114,1058,84,215,120,1093,120,1061,88,1091,121,1059,89,65288,40,65289,41,65292,44,65297,49,65307,59,65311,63],\"qps-ploc\":[160,32,8211,45,65374,126,8218,44,65306,58,65281,33,8216,96,8245,96,180,96,12494,47,1047,51,1073,54,1072,97,1040,65,1068,98,1042,66,1089,99,1057,67,1077,101,1045,69,1053,72,305,105,1050,75,921,73,1052,77,1086,111,1054,79,1088,112,1056,80,1075,114,1058,84,215,120,1093,120,1061,88,1091,121,1059,89,65288,40,65289,41,65292,44,65297,49,65307,59,65311,63],\"ru\":[65374,126,8218,44,65306,58,65281,33,8216,96,8245,96,180,96,12494,47,305,105,921,73,1009,112,215,120,65288,40,65289,41,65292,44,65297,49,65307,59,65311,63],\"tr\":[160,32,8211,45,65374,126,8218,44,65306,58,65281,33,8245,96,180,96,12494,47,1047,51,1073,54,1072,97,1040,65,1068,98,1042,66,1089,99,1057,67,1077,101,1045,69,1053,72,1050,75,921,73,1052,77,1086,111,1054,79,1009,112,1088,112,1056,80,1075,114,1058,84,215,120,1093,120,1061,88,1091,121,1059,89,65288,40,65289,41,65292,44,65297,49,65307,59,65311,63],\"zh-hans\":[160,32,65374,126,8218,44,8245,96,180,96,12494,47,1047,51,1073,54,1072,97,1040,65,1068,98,1042,66,1089,99,1057,67,1077,101,1045,69,1053,72,305,105,1050,75,921,73,1052,77,1086,111,1054,79,1009,112,1088,112,1056,80,1075,114,1058,84,215,120,1093,120,1061,88,1091,121,1059,89,65297,49],\"zh-hant\":[8211,45,65374,126,8218,44,180,96,12494,47,1047,51,1073,54,1072,97,1040,65,1068,98,1042,66,1089,99,1057,67,1077,101,1045,69,1053,72,305,105,1050,75,921,73,1052,77,1086,111,1054,79,1009,112,1088,112,1056,80,1075,114,1058,84,215,120,1093,120,1061,88,1091,121,1059,89]}")), We.cache = new ao((e) => {
		const t = e.split(",");
		function n(c) {
			const h = /* @__PURE__ */ new Map();
			for (let m = 0; m < c.length; m += 2) h.set(c[m], c[m + 1]);
			return h;
		}
		function r(c, h) {
			const m = new Map(c);
			for (const [g, f] of h) m.set(g, f);
			return m;
		}
		function s(c, h) {
			if (!c) return h;
			const m = /* @__PURE__ */ new Map();
			for (const [g, f] of c) h.has(g) && m.set(g, f);
			return m;
		}
		const i = We.ambiguousCharacterData.value;
		let o = t.filter((c) => !c.startsWith("_") && Object.hasOwn(i, c));
		o.length === 0 && (o = ["_default"]);
		let l;
		for (const c of o) {
			const h = n(i[c]);
			l = s(l, h);
		}
		const u = r(n(i._common), l);
		return new We(u);
	}), We._locales = new Bn(() => Object.keys(We.ambiguousCharacterData.value).filter((e) => !e.startsWith("_")));
	var rn = class yn {
		static getRawData() {
			return JSON.parse("{\"_common\":[11,12,13,127,847,1564,4447,4448,6068,6069,6155,6156,6157,6158,7355,7356,8192,8193,8194,8195,8196,8197,8198,8199,8200,8201,8202,8204,8205,8206,8207,8234,8235,8236,8237,8238,8239,8287,8288,8289,8290,8291,8292,8293,8294,8295,8296,8297,8298,8299,8300,8301,8302,8303,10240,12644,65024,65025,65026,65027,65028,65029,65030,65031,65032,65033,65034,65035,65036,65037,65038,65039,65279,65440,65520,65521,65522,65523,65524,65525,65526,65527,65528,65532,78844,119155,119156,119157,119158,119159,119160,119161,119162,917504,917505,917506,917507,917508,917509,917510,917511,917512,917513,917514,917515,917516,917517,917518,917519,917520,917521,917522,917523,917524,917525,917526,917527,917528,917529,917530,917531,917532,917533,917534,917535,917536,917537,917538,917539,917540,917541,917542,917543,917544,917545,917546,917547,917548,917549,917550,917551,917552,917553,917554,917555,917556,917557,917558,917559,917560,917561,917562,917563,917564,917565,917566,917567,917568,917569,917570,917571,917572,917573,917574,917575,917576,917577,917578,917579,917580,917581,917582,917583,917584,917585,917586,917587,917588,917589,917590,917591,917592,917593,917594,917595,917596,917597,917598,917599,917600,917601,917602,917603,917604,917605,917606,917607,917608,917609,917610,917611,917612,917613,917614,917615,917616,917617,917618,917619,917620,917621,917622,917623,917624,917625,917626,917627,917628,917629,917630,917631,917760,917761,917762,917763,917764,917765,917766,917767,917768,917769,917770,917771,917772,917773,917774,917775,917776,917777,917778,917779,917780,917781,917782,917783,917784,917785,917786,917787,917788,917789,917790,917791,917792,917793,917794,917795,917796,917797,917798,917799,917800,917801,917802,917803,917804,917805,917806,917807,917808,917809,917810,917811,917812,917813,917814,917815,917816,917817,917818,917819,917820,917821,917822,917823,917824,917825,917826,917827,917828,917829,917830,917831,917832,917833,917834,917835,917836,917837,917838,917839,917840,917841,917842,917843,917844,917845,917846,917847,917848,917849,917850,917851,917852,917853,917854,917855,917856,917857,917858,917859,917860,917861,917862,917863,917864,917865,917866,917867,917868,917869,917870,917871,917872,917873,917874,917875,917876,917877,917878,917879,917880,917881,917882,917883,917884,917885,917886,917887,917888,917889,917890,917891,917892,917893,917894,917895,917896,917897,917898,917899,917900,917901,917902,917903,917904,917905,917906,917907,917908,917909,917910,917911,917912,917913,917914,917915,917916,917917,917918,917919,917920,917921,917922,917923,917924,917925,917926,917927,917928,917929,917930,917931,917932,917933,917934,917935,917936,917937,917938,917939,917940,917941,917942,917943,917944,917945,917946,917947,917948,917949,917950,917951,917952,917953,917954,917955,917956,917957,917958,917959,917960,917961,917962,917963,917964,917965,917966,917967,917968,917969,917970,917971,917972,917973,917974,917975,917976,917977,917978,917979,917980,917981,917982,917983,917984,917985,917986,917987,917988,917989,917990,917991,917992,917993,917994,917995,917996,917997,917998,917999],\"cs\":[173,8203,12288],\"de\":[173,8203,12288],\"es\":[8203,12288],\"fr\":[173,8203,12288],\"it\":[160,173,12288],\"ja\":[173],\"ko\":[173,12288],\"pl\":[173,8203,12288],\"pt-BR\":[173,8203,12288],\"qps-ploc\":[160,173,8203,12288],\"ru\":[173,12288],\"tr\":[160,173,8203,12288],\"zh-hans\":[160,173,8203,12288],\"zh-hant\":[173,12288]}");
		}
		static getData() {
			return this._data || (this._data = new Set([...Object.values(yn.getRawData())].flat())), this._data;
		}
		static isInvisibleCharacter(t) {
			return yn.getData().has(t);
		}
		static get codePoints() {
			return yn.getData();
		}
	};
	ls = rn, ls._data = void 0;
	const Un = "default", bo = "$initialize";
	var vo = class {
		constructor(e, t, n, r, s) {
			this.vsWorker = e, this.req = t, this.channel = n, this.method = r, this.args = s, this.type = 0;
		}
	}, cs = class {
		constructor(e, t, n, r) {
			this.vsWorker = e, this.seq = t, this.res = n, this.err = r, this.type = 1;
		}
	}, yo = class {
		constructor(e, t, n, r, s) {
			this.vsWorker = e, this.req = t, this.channel = n, this.eventName = r, this.arg = s, this.type = 2;
		}
	}, Lo = class {
		constructor(e, t, n) {
			this.vsWorker = e, this.req = t, this.event = n, this.type = 3;
		}
	}, _o = class {
		constructor(e, t) {
			this.vsWorker = e, this.req = t, this.type = 4;
		}
	}, No = class {
		constructor(e) {
			this._workerId = -1, this._handler = e, this._lastSentReq = 0, this._pendingReplies = Object.create(null), this._pendingEmitters = /* @__PURE__ */ new Map(), this._pendingEvents = /* @__PURE__ */ new Map();
		}
		setWorkerId(e) {
			this._workerId = e;
		}
		async sendMessage(e, t, n) {
			const r = String(++this._lastSentReq);
			return new Promise((s, i) => {
				this._pendingReplies[r] = {
					resolve: s,
					reject: i
				}, this._send(new vo(this._workerId, r, e, t, n));
			});
		}
		listen(e, t, n) {
			let r = null;
			const s = new ve({
				onWillAddFirstListener: () => {
					r = String(++this._lastSentReq), this._pendingEmitters.set(r, s), this._send(new yo(this._workerId, r, e, t, n));
				},
				onDidRemoveLastListener: () => {
					this._pendingEmitters.delete(r), this._send(new _o(this._workerId, r)), r = null;
				}
			});
			return s.event;
		}
		handleMessage(e) {
			!e || !e.vsWorker || this._workerId !== -1 && e.vsWorker !== this._workerId || this._handleMessage(e);
		}
		createProxyToRemoteChannel(e, t) {
			return new Proxy(Object.create(null), { get: (n, r) => (typeof r == "string" && !n[r] && (ms(r) ? n[r] = (s) => this.listen(e, r, s) : hs(r) ? n[r] = this.listen(e, r, void 0) : r.charCodeAt(0) === 36 && (n[r] = async (...s) => (await t?.(), this.sendMessage(e, r, s)))), n[r]) });
		}
		_handleMessage(e) {
			switch (e.type) {
				case 1: return this._handleReplyMessage(e);
				case 0: return this._handleRequestMessage(e);
				case 2: return this._handleSubscribeEventMessage(e);
				case 3: return this._handleEventMessage(e);
				case 4: return this._handleUnsubscribeEventMessage(e);
			}
		}
		_handleReplyMessage(e) {
			if (!this._pendingReplies[e.seq]) {
				console.warn("Got reply to unknown seq");
				return;
			}
			const t = this._pendingReplies[e.seq];
			if (delete this._pendingReplies[e.seq], e.err) {
				let n = e.err;
				if (e.err.$isError) {
					const r = /* @__PURE__ */ new Error();
					r.name = e.err.name, r.message = e.err.message, r.stack = e.err.stack, n = r;
				}
				t.reject(n);
				return;
			}
			t.resolve(e.res);
		}
		_handleRequestMessage(e) {
			const t = e.req;
			this._handler.handleMessage(e.channel, e.method, e.args).then((n) => {
				this._send(new cs(this._workerId, t, n, void 0));
			}, (n) => {
				n.detail instanceof Error && (n.detail = Cn(n.detail)), this._send(new cs(this._workerId, t, void 0, Cn(n)));
			});
		}
		_handleSubscribeEventMessage(e) {
			const t = e.req, n = this._handler.handleEvent(e.channel, e.eventName, e.arg)((r) => {
				this._send(new Lo(this._workerId, t, r));
			});
			this._pendingEvents.set(t, n);
		}
		_handleEventMessage(e) {
			const t = this._pendingEmitters.get(e.req);
			if (t === void 0) {
				console.warn("Got event for unknown req");
				return;
			}
			t.fire(e.event);
		}
		_handleUnsubscribeEventMessage(e) {
			const t = this._pendingEvents.get(e.req);
			if (t === void 0) {
				console.warn("Got unsubscribe for unknown req");
				return;
			}
			t.dispose(), this._pendingEvents.delete(e.req);
		}
		_send(e) {
			const t = [];
			if (e.type === 0) for (let n = 0; n < e.args.length; n++) {
				const r = e.args[n];
				r instanceof ArrayBuffer && t.push(r);
			}
			else e.type === 1 && e.res instanceof ArrayBuffer && t.push(e.res);
			this._handler.sendMessage(e, t);
		}
	};
	function hs(e) {
		return e[0] === "o" && e[1] === "n" && us(e.charCodeAt(2));
	}
	function ms(e) {
		return /^onDynamic/.test(e) && us(e.charCodeAt(9));
	}
	var Ro = class {
		constructor(e, t) {
			this._localChannels = /* @__PURE__ */ new Map(), this._remoteChannels = /* @__PURE__ */ new Map(), this._protocol = new No({
				sendMessage: (n, r) => {
					e(n, r);
				},
				handleMessage: (n, r, s) => this._handleMessage(n, r, s),
				handleEvent: (n, r, s) => this._handleEvent(n, r, s)
			}), this.requestHandler = t(this);
		}
		onmessage(e) {
			this._protocol.handleMessage(e);
		}
		_handleMessage(e, t, n) {
			if (e === Un && t === bo) return this.initialize(n[0]);
			const r = e === Un ? this.requestHandler : this._localChannels.get(e);
			if (!r) return Promise.reject(/* @__PURE__ */ new Error(`Missing channel ${e} on worker thread`));
			const s = r[t];
			if (typeof s != "function") return Promise.reject(/* @__PURE__ */ new Error(`Missing method ${t} on worker thread channel ${e}`));
			try {
				return Promise.resolve(s.apply(r, n));
			} catch (i) {
				return Promise.reject(i);
			}
		}
		_handleEvent(e, t, n) {
			const r = e === Un ? this.requestHandler : this._localChannels.get(e);
			if (!r) throw new Error(`Missing channel ${e} on worker thread`);
			if (ms(t)) {
				const s = r[t];
				if (typeof s != "function") throw new Error(`Missing dynamic event ${t} on request handler.`);
				const i = s.call(r, n);
				if (typeof i != "function") throw new Error(`Missing dynamic event ${t} on request handler.`);
				return i;
			}
			if (hs(t)) {
				const s = r[t];
				if (typeof s != "function") throw new Error(`Missing event ${t} on request handler.`);
				return s;
			}
			throw new Error(`Malformed event name ${t}`);
		}
		getChannel(e) {
			let t = this._remoteChannels.get(e);
			return t === void 0 && (t = this._protocol.createProxyToRemoteChannel(e), this._remoteChannels.set(e, t)), t;
		}
		async initialize(e) {
			this._protocol.setWorkerId(e);
		}
	};
	let fs = !1;
	function So(e) {
		if (fs) throw new Error("WebWorker already initialized!");
		fs = !0;
		const t = new Ro((n) => globalThis.postMessage(n), (n) => e(n));
		return globalThis.onmessage = (n) => {
			t.onmessage(n.data);
		}, t;
	}
	var Pe = class {
		constructor(e, t, n, r) {
			this.originalStart = e, this.originalLength = t, this.modifiedStart = n, this.modifiedLength = r;
		}
		getOriginalEnd() {
			return this.originalStart + this.originalLength;
		}
		getModifiedEnd() {
			return this.modifiedStart + this.modifiedLength;
		}
	};
	const gs = typeof Buffer < "u";
	new Bn(() => /* @__PURE__ */ new Uint8Array(256));
	let Hn;
	var xo = class da {
		static wrap(t) {
			return gs && !Buffer.isBuffer(t) && (t = Buffer.from(t.buffer, t.byteOffset, t.byteLength)), new da(t);
		}
		constructor(t) {
			this.buffer = t, this.byteLength = this.buffer.byteLength;
		}
		toString() {
			return gs ? this.buffer.toString() : (Hn || (Hn = new TextDecoder(void 0, { ignoreBOM: !0 })), Hn.decode(this.buffer));
		}
	};
	const ds = "0123456789abcdef";
	function Eo({ buffer: e }) {
		const t = e.toHex;
		if (typeof t == "function") return t.call(e);
		let n = "";
		for (let r = 0; r < e.length; r++) {
			const s = e[r];
			n += ds[s >>> 4], n += ds[s & 15];
		}
		return n;
	}
	var ps;
	function ws(e, t) {
		return (t << 5) - t + e | 0;
	}
	function Co(e, t) {
		t = ws(149417, t);
		for (let n = 0, r = e.length; n < r; n++) t = ws(e.charCodeAt(n), t);
		return t;
	}
	function zn(e, t, n = 32) {
		const r = n - t, s = ~((1 << r) - 1);
		return (e << t | (s & e) >>> r) >>> 0;
	}
	function Ct(e, t = 32) {
		return e instanceof ArrayBuffer ? Eo(xo.wrap(new Uint8Array(e))) : (e >>> 0).toString(16).padStart(t / 4, "0");
	}
	ps = class pa {
		constructor() {
			this._h0 = 1732584193, this._h1 = 4023233417, this._h2 = 2562383102, this._h3 = 271733878, this._h4 = 3285377520, this._buff = /* @__PURE__ */ new Uint8Array(67), this._buffDV = new DataView(this._buff.buffer), this._buffLen = 0, this._totalLen = 0, this._leftoverHighSurrogate = 0, this._finished = !1;
		}
		update(t) {
			const n = t.length;
			if (n === 0) return;
			const r = this._buff;
			let s = this._buffLen, i = this._leftoverHighSurrogate, o, l;
			for (i !== 0 ? (o = i, l = -1, i = 0) : (o = t.charCodeAt(0), l = 0);;) {
				let u = o;
				if (xe(o)) if (l + 1 < n) {
					const c = t.charCodeAt(l + 1);
					tt(c) ? (l++, u = Wn(o, c)) : u = 65533;
				} else {
					i = o;
					break;
				}
				else tt(o) && (u = 65533);
				if (s = this._push(r, s, u), l++, l < n) o = t.charCodeAt(l);
				else break;
			}
			this._buffLen = s, this._leftoverHighSurrogate = i;
		}
		_push(t, n, r) {
			return r < 128 ? t[n++] = r : r < 2048 ? (t[n++] = 192 | (r & 1984) >>> 6, t[n++] = 128 | (r & 63) >>> 0) : r < 65536 ? (t[n++] = 224 | (r & 61440) >>> 12, t[n++] = 128 | (r & 4032) >>> 6, t[n++] = 128 | (r & 63) >>> 0) : (t[n++] = 240 | (r & 1835008) >>> 18, t[n++] = 128 | (r & 258048) >>> 12, t[n++] = 128 | (r & 4032) >>> 6, t[n++] = 128 | (r & 63) >>> 0), n >= 64 && (this._step(), n -= 64, this._totalLen += 64, t[0] = t[64], t[1] = t[65], t[2] = t[66]), n;
		}
		digest() {
			return this._finished || (this._finished = !0, this._leftoverHighSurrogate && (this._leftoverHighSurrogate = 0, this._buffLen = this._push(this._buff, this._buffLen, 65533)), this._totalLen += this._buffLen, this._wrapUp()), Ct(this._h0) + Ct(this._h1) + Ct(this._h2) + Ct(this._h3) + Ct(this._h4);
		}
		_wrapUp() {
			this._buff[this._buffLen++] = 128, this._buff.subarray(this._buffLen).fill(0), this._buffLen > 56 && (this._step(), this._buff.fill(0));
			const t = 8 * this._totalLen;
			this._buffDV.setUint32(56, Math.floor(t / 4294967296), !1), this._buffDV.setUint32(60, t % 4294967296, !1), this._step();
		}
		_step() {
			const t = pa._bigBlock32, n = this._buffDV;
			for (let m = 0; m < 64; m += 4) t.setUint32(m, n.getUint32(m, !1), !1);
			for (let m = 64; m < 320; m += 4) t.setUint32(m, zn(t.getUint32(m - 12, !1) ^ t.getUint32(m - 32, !1) ^ t.getUint32(m - 56, !1) ^ t.getUint32(m - 64, !1), 1), !1);
			let r = this._h0, s = this._h1, i = this._h2, o = this._h3, l = this._h4, u, c, h;
			for (let m = 0; m < 80; m++) m < 20 ? (u = s & i | ~s & o, c = 1518500249) : m < 40 ? (u = s ^ i ^ o, c = 1859775393) : m < 60 ? (u = s & i | s & o | i & o, c = 2400959708) : (u = s ^ i ^ o, c = 3395469782), h = zn(r, 5) + u + l + c + t.getUint32(m * 4, !1) & 4294967295, l = o, o = i, i = zn(s, 30), s = r, r = h;
			this._h0 = this._h0 + r & 4294967295, this._h1 = this._h1 + s & 4294967295, this._h2 = this._h2 + i & 4294967295, this._h3 = this._h3 + o & 4294967295, this._h4 = this._h4 + l & 4294967295;
		}
	}, ps._bigBlock32 = /* @__PURE__ */ new DataView(/* @__PURE__ */ new ArrayBuffer(320));
	var bs = class {
		constructor(e) {
			this.source = e;
		}
		getElements() {
			const e = this.source, t = new Int32Array(e.length);
			for (let n = 0, r = e.length; n < r; n++) t[n] = e.charCodeAt(n);
			return t;
		}
	}, vs = class {
		constructor(e) {
			let t = 0;
			for (let r = 0; r < e.length;) {
				const s = e.charCodeAt(r);
				r += xe(s) && r + 1 < e.length && tt(e.charCodeAt(r + 1)) ? 2 : 1, t++;
			}
			this.elements = new Int32Array(t), this.offsets = new Int32Array(t + 1);
			let n = 0;
			for (let r = 0; r < e.length; n++) {
				this.offsets[n] = r;
				const s = e.charCodeAt(r);
				if (xe(s) && r + 1 < e.length) {
					const i = e.charCodeAt(r + 1);
					if (tt(i)) {
						this.elements[n] = Wn(s, i), r += 2;
						continue;
					}
				}
				this.elements[n] = s, r++;
			}
			this.offsets[t] = e.length;
		}
		getElements() {
			return this.elements;
		}
		getOffset(e) {
			return this.offsets[e];
		}
	};
	function Mo(e, t, n) {
		if (!ys(e) && !ys(t)) return new On(new bs(e), new bs(t)).ComputeDiff(n).changes;
		const r = new vs(e), s = new vs(t);
		return new On(r, s).ComputeDiff(n).changes.map((i) => {
			const o = r.getOffset(i.originalStart), l = r.getOffset(i.originalStart + i.originalLength), u = s.getOffset(i.modifiedStart), c = s.getOffset(i.modifiedStart + i.modifiedLength);
			return {
				originalStart: o,
				originalLength: l - o,
				modifiedStart: u,
				modifiedLength: c - u
			};
		});
	}
	function ys(e) {
		for (let t = 0; t + 1 < e.length; t++) if (xe(e.charCodeAt(t)) && tt(e.charCodeAt(t + 1))) return !0;
		return !1;
	}
	var nt = class {
		static Assert(e, t) {
			if (!e) throw new Error(t);
		}
	}, rt = class {
		static Copy(e, t, n, r, s) {
			for (let i = 0; i < s; i++) n[r + i] = e[t + i];
		}
		static Copy2(e, t, n, r, s) {
			for (let i = 0; i < s; i++) n[r + i] = e[t + i];
		}
	}, Ls = class {
		constructor() {
			this.m_changes = [], this.m_originalStart = 1073741824, this.m_modifiedStart = 1073741824, this.m_originalCount = 0, this.m_modifiedCount = 0;
		}
		MarkNextChange() {
			(this.m_originalCount > 0 || this.m_modifiedCount > 0) && this.m_changes.push(new Pe(this.m_originalStart, this.m_originalCount, this.m_modifiedStart, this.m_modifiedCount)), this.m_originalCount = 0, this.m_modifiedCount = 0, this.m_originalStart = 1073741824, this.m_modifiedStart = 1073741824;
		}
		AddOriginalElement(e, t) {
			this.m_originalStart = Math.min(this.m_originalStart, e), this.m_modifiedStart = Math.min(this.m_modifiedStart, t), this.m_originalCount++;
		}
		AddModifiedElement(e, t) {
			this.m_originalStart = Math.min(this.m_originalStart, e), this.m_modifiedStart = Math.min(this.m_modifiedStart, t), this.m_modifiedCount++;
		}
		getChanges() {
			return (this.m_originalCount > 0 || this.m_modifiedCount > 0) && this.MarkNextChange(), this.m_changes;
		}
		getReverseChanges() {
			return (this.m_originalCount > 0 || this.m_modifiedCount > 0) && this.MarkNextChange(), this.m_changes.reverse(), this.m_changes;
		}
	}, On = class yt {
		constructor(t, n, r = null) {
			this.ContinueProcessingPredicate = r, this._originalSequence = t, this._modifiedSequence = n;
			const [s, i, o] = yt._getElements(t), [l, u, c] = yt._getElements(n);
			this._hasStrings = o && c, this._originalStringElements = s, this._originalElementsOrHash = i, this._modifiedStringElements = l, this._modifiedElementsOrHash = u, this.m_forwardHistory = [], this.m_reverseHistory = [];
		}
		static _isStringArray(t) {
			return t.length > 0 && typeof t[0] == "string";
		}
		static _getElements(t) {
			const n = t.getElements();
			if (yt._isStringArray(n)) {
				const r = new Int32Array(n.length);
				for (let s = 0, i = n.length; s < i; s++) r[s] = Co(n[s], 0);
				return [
					n,
					r,
					!0
				];
			}
			return n instanceof Int32Array ? [
				[],
				n,
				!1
			] : [
				[],
				new Int32Array(n),
				!1
			];
		}
		ElementsAreEqual(t, n) {
			return this._originalElementsOrHash[t] !== this._modifiedElementsOrHash[n] ? !1 : this._hasStrings ? this._originalStringElements[t] === this._modifiedStringElements[n] : !0;
		}
		ElementsAreStrictEqual(t, n) {
			return this.ElementsAreEqual(t, n) ? yt._getStrictElement(this._originalSequence, t) === yt._getStrictElement(this._modifiedSequence, n) : !1;
		}
		static _getStrictElement(t, n) {
			return typeof t.getStrictElement == "function" ? t.getStrictElement(n) : null;
		}
		OriginalElementsAreEqual(t, n) {
			return this._originalElementsOrHash[t] !== this._originalElementsOrHash[n] ? !1 : this._hasStrings ? this._originalStringElements[t] === this._originalStringElements[n] : !0;
		}
		ModifiedElementsAreEqual(t, n) {
			return this._modifiedElementsOrHash[t] !== this._modifiedElementsOrHash[n] ? !1 : this._hasStrings ? this._modifiedStringElements[t] === this._modifiedStringElements[n] : !0;
		}
		ComputeDiff(t) {
			return this._ComputeDiff(0, this._originalElementsOrHash.length - 1, 0, this._modifiedElementsOrHash.length - 1, t);
		}
		_ComputeDiff(t, n, r, s, i) {
			const o = [!1];
			let l = this.ComputeDiffRecursive(t, n, r, s, o);
			return i && (l = this.PrettifyChanges(l)), {
				quitEarly: o[0],
				changes: l
			};
		}
		ComputeDiffRecursive(t, n, r, s, i) {
			for (i[0] = !1; t <= n && r <= s && this.ElementsAreEqual(t, r);) t++, r++;
			for (; n >= t && s >= r && this.ElementsAreEqual(n, s);) n--, s--;
			if (t > n || r > s) {
				let m;
				return r <= s ? (nt.Assert(t === n + 1, "originalStart should only be one more than originalEnd"), m = [new Pe(t, 0, r, s - r + 1)]) : t <= n ? (nt.Assert(r === s + 1, "modifiedStart should only be one more than modifiedEnd"), m = [new Pe(t, n - t + 1, r, 0)]) : (nt.Assert(t === n + 1, "originalStart should only be one more than originalEnd"), nt.Assert(r === s + 1, "modifiedStart should only be one more than modifiedEnd"), m = []), m;
			}
			const o = [0], l = [0], u = this.ComputeRecursionPoint(t, n, r, s, o, l, i), c = o[0], h = l[0];
			if (u !== null) return u;
			if (!i[0]) {
				const m = this.ComputeDiffRecursive(t, c, r, h, i);
				let g = [];
				return i[0] ? g = [new Pe(c + 1, n - (c + 1) + 1, h + 1, s - (h + 1) + 1)] : g = this.ComputeDiffRecursive(c + 1, n, h + 1, s, i), this.ConcatenateChanges(m, g);
			}
			return [new Pe(t, n - t + 1, r, s - r + 1)];
		}
		WALKTRACE(t, n, r, s, i, o, l, u, c, h, m, g, f, d, p, y, v, L) {
			let b = null, x = null, N = new Ls(), R = n, _ = r, S = f[0] - y[0] - s, M = -1073741824, $ = this.m_forwardHistory.length - 1;
			do {
				const A = S + t;
				A === R || A < _ && c[A - 1] < c[A + 1] ? (m = c[A + 1], d = m - S - s, m < M && N.MarkNextChange(), M = m, N.AddModifiedElement(m + 1, d), S = A + 1 - t) : (m = c[A - 1] + 1, d = m - S - s, m < M && N.MarkNextChange(), M = m - 1, N.AddOriginalElement(m, d + 1), S = A - 1 - t), $ >= 0 && (c = this.m_forwardHistory[$], t = c[0], R = 1, _ = c.length - 1);
			} while (--$ >= -1);
			if (b = N.getReverseChanges(), L[0]) {
				let A = f[0] + 1, re = y[0] + 1;
				if (b !== null && b.length > 0) {
					const k = b[b.length - 1];
					A = Math.max(A, k.getOriginalEnd()), re = Math.max(re, k.getModifiedEnd());
				}
				x = [new Pe(A, g - A + 1, re, p - re + 1)];
			} else {
				N = new Ls(), R = o, _ = l, S = f[0] - y[0] - u, M = 1073741824, $ = v ? this.m_reverseHistory.length - 1 : this.m_reverseHistory.length - 2;
				do {
					const A = S + i;
					A === R || A < _ && h[A - 1] >= h[A + 1] ? (m = h[A + 1] - 1, d = m - S - u, m > M && N.MarkNextChange(), M = m + 1, N.AddOriginalElement(m + 1, d + 1), S = A + 1 - i) : (m = h[A - 1], d = m - S - u, m > M && N.MarkNextChange(), M = m, N.AddModifiedElement(m + 1, d + 1), S = A - 1 - i), $ >= 0 && (h = this.m_reverseHistory[$], i = h[0], R = 1, _ = h.length - 1);
				} while (--$ >= -1);
				x = N.getChanges();
			}
			return this.ConcatenateChanges(b, x);
		}
		ComputeRecursionPoint(t, n, r, s, i, o, l) {
			let u = 0, c = 0, h = 0, m = 0, g = 0, f = 0;
			t--, r--, i[0] = 0, o[0] = 0, this.m_forwardHistory = [], this.m_reverseHistory = [];
			const d = n - t + (s - r), p = d + 1, y = new Int32Array(p), v = new Int32Array(p), L = s - r, b = n - t, x = t - r, N = n - s, R = (b - L) % 2 === 0;
			y[L] = t, v[b] = n, l[0] = !1;
			for (let _ = 1; _ <= d / 2 + 1; _++) {
				let S = 0, M = 0;
				h = this.ClipDiagonalBound(L - _, _, L, p), m = this.ClipDiagonalBound(L + _, _, L, p);
				for (let A = h; A <= m; A += 2) {
					A === h || A < m && y[A - 1] < y[A + 1] ? u = y[A + 1] : u = y[A - 1] + 1, c = u - (A - L) - x;
					const re = u;
					for (; u < n && c < s && this.ElementsAreEqual(u + 1, c + 1);) u++, c++;
					if (y[A] = u, u + c > S + M && (S = u, M = c), !R && Math.abs(A - b) <= _ - 1 && u >= v[A]) return i[0] = u, o[0] = c, re <= v[A] && _ <= 1448 ? this.WALKTRACE(L, h, m, x, b, g, f, N, y, v, u, n, i, c, s, o, R, l) : null;
				}
				const $ = (S - t + (M - r) - _) / 2;
				if (this.ContinueProcessingPredicate !== null && !this.ContinueProcessingPredicate(S, $)) return l[0] = !0, i[0] = S, o[0] = M, $ > 0 && _ <= 1448 ? this.WALKTRACE(L, h, m, x, b, g, f, N, y, v, u, n, i, c, s, o, R, l) : (t++, r++, [new Pe(t, n - t + 1, r, s - r + 1)]);
				g = this.ClipDiagonalBound(b - _, _, b, p), f = this.ClipDiagonalBound(b + _, _, b, p);
				for (let A = g; A <= f; A += 2) {
					A === g || A < f && v[A - 1] >= v[A + 1] ? u = v[A + 1] - 1 : u = v[A - 1], c = u - (A - b) - N;
					const re = u;
					for (; u > t && c > r && this.ElementsAreEqual(u, c);) u--, c--;
					if (v[A] = u, R && Math.abs(A - L) <= _ && u <= y[A]) return i[0] = u, o[0] = c, re >= y[A] && _ <= 1448 ? this.WALKTRACE(L, h, m, x, b, g, f, N, y, v, u, n, i, c, s, o, R, l) : null;
				}
				if (_ <= 1447) {
					let A = new Int32Array(m - h + 2);
					A[0] = L - h + 1, rt.Copy2(y, h, A, 1, m - h + 1), this.m_forwardHistory.push(A), A = new Int32Array(f - g + 2), A[0] = b - g + 1, rt.Copy2(v, g, A, 1, f - g + 1), this.m_reverseHistory.push(A);
				}
			}
			return this.WALKTRACE(L, h, m, x, b, g, f, N, y, v, u, n, i, c, s, o, R, l);
		}
		PrettifyChanges(t) {
			for (let n = 0; n < t.length; n++) {
				const r = t[n], s = n < t.length - 1 ? t[n + 1].originalStart : this._originalElementsOrHash.length, i = n < t.length - 1 ? t[n + 1].modifiedStart : this._modifiedElementsOrHash.length, o = r.originalLength > 0, l = r.modifiedLength > 0;
				for (; r.originalStart + r.originalLength < s && r.modifiedStart + r.modifiedLength < i && (!o || this.OriginalElementsAreEqual(r.originalStart, r.originalStart + r.originalLength)) && (!l || this.ModifiedElementsAreEqual(r.modifiedStart, r.modifiedStart + r.modifiedLength));) {
					const c = this.ElementsAreStrictEqual(r.originalStart, r.modifiedStart);
					if (this.ElementsAreStrictEqual(r.originalStart + r.originalLength, r.modifiedStart + r.modifiedLength) && !c) break;
					r.originalStart++, r.modifiedStart++;
				}
				const u = [null];
				if (n < t.length - 1 && this.ChangesOverlap(t[n], t[n + 1], u)) {
					t[n] = u[0], t.splice(n + 1, 1), n--;
					continue;
				}
			}
			for (let n = t.length - 1; n >= 0; n--) {
				const r = t[n];
				let s = 0, i = 0;
				if (n > 0) {
					const m = t[n - 1];
					s = m.originalStart + m.originalLength, i = m.modifiedStart + m.modifiedLength;
				}
				const o = r.originalLength > 0, l = r.modifiedLength > 0;
				let u = 0, c = this._boundaryScore(r.originalStart, r.originalLength, r.modifiedStart, r.modifiedLength);
				for (let m = 1;; m++) {
					const g = r.originalStart - m, f = r.modifiedStart - m;
					if (g < s || f < i || o && !this.OriginalElementsAreEqual(g, g + r.originalLength) || l && !this.ModifiedElementsAreEqual(f, f + r.modifiedLength)) break;
					const d = (g === s && f === i ? 5 : 0) + this._boundaryScore(g, r.originalLength, f, r.modifiedLength);
					d > c && (c = d, u = m);
				}
				r.originalStart -= u, r.modifiedStart -= u;
				const h = [null];
				if (n > 0 && this.ChangesOverlap(t[n - 1], t[n], h)) {
					t[n - 1] = h[0], t.splice(n, 1), n++;
					continue;
				}
			}
			if (this._hasStrings) for (let n = 1, r = t.length; n < r; n++) {
				const s = t[n - 1], i = t[n], o = i.originalStart - s.originalStart - s.originalLength, l = s.originalStart, u = i.originalStart + i.originalLength, c = u - l, h = s.modifiedStart, m = i.modifiedStart + i.modifiedLength, g = m - h;
				if (o < 5 && c < 20 && g < 20) {
					const f = this._findBetterContiguousSequence(l, c, h, g, o);
					if (f) {
						const [d, p] = f;
						(d !== s.originalStart + s.originalLength || p !== s.modifiedStart + s.modifiedLength) && (s.originalLength = d - s.originalStart, s.modifiedLength = p - s.modifiedStart, i.originalStart = d + o, i.modifiedStart = p + o, i.originalLength = u - i.originalStart, i.modifiedLength = m - i.modifiedStart);
					}
				}
			}
			return t;
		}
		_findBetterContiguousSequence(t, n, r, s, i) {
			if (n < i || s < i) return null;
			const o = t + n - i + 1, l = r + s - i + 1;
			let u = 0, c = 0, h = 0;
			for (let m = t; m < o; m++) for (let g = r; g < l; g++) {
				const f = this._contiguousSequenceScore(m, g, i);
				f > 0 && f > u && (u = f, c = m, h = g);
			}
			return u > 0 ? [c, h] : null;
		}
		_contiguousSequenceScore(t, n, r) {
			let s = 0;
			for (let i = 0; i < r; i++) {
				if (!this.ElementsAreEqual(t + i, n + i)) return 0;
				s += this._originalStringElements[t + i].length;
			}
			return s;
		}
		_OriginalIsBoundary(t) {
			return t <= 0 || t >= this._originalElementsOrHash.length - 1 ? !0 : this._hasStrings && /^\s*$/.test(this._originalStringElements[t]);
		}
		_OriginalRegionIsBoundary(t, n) {
			if (this._OriginalIsBoundary(t) || this._OriginalIsBoundary(t - 1)) return !0;
			if (n > 0) {
				const r = t + n;
				if (this._OriginalIsBoundary(r - 1) || this._OriginalIsBoundary(r)) return !0;
			}
			return !1;
		}
		_ModifiedIsBoundary(t) {
			return t <= 0 || t >= this._modifiedElementsOrHash.length - 1 ? !0 : this._hasStrings && /^\s*$/.test(this._modifiedStringElements[t]);
		}
		_ModifiedRegionIsBoundary(t, n) {
			if (this._ModifiedIsBoundary(t) || this._ModifiedIsBoundary(t - 1)) return !0;
			if (n > 0) {
				const r = t + n;
				if (this._ModifiedIsBoundary(r - 1) || this._ModifiedIsBoundary(r)) return !0;
			}
			return !1;
		}
		_boundaryScore(t, n, r, s) {
			return (this._OriginalRegionIsBoundary(t, n) ? 1 : 0) + (this._ModifiedRegionIsBoundary(r, s) ? 1 : 0);
		}
		ConcatenateChanges(t, n) {
			const r = [];
			if (t.length === 0 || n.length === 0) return n.length > 0 ? n : t;
			if (this.ChangesOverlap(t[t.length - 1], n[0], r)) {
				const s = new Array(t.length + n.length - 1);
				return rt.Copy(t, 0, s, 0, t.length - 1), s[t.length - 1] = r[0], rt.Copy(n, 1, s, t.length, n.length - 1), s;
			} else {
				const s = new Array(t.length + n.length);
				return rt.Copy(t, 0, s, 0, t.length), rt.Copy(n, 0, s, t.length, n.length), s;
			}
		}
		ChangesOverlap(t, n, r) {
			if (nt.Assert(t.originalStart <= n.originalStart, "Left change is not less than or equal to right change"), nt.Assert(t.modifiedStart <= n.modifiedStart, "Left change is not less than or equal to right change"), t.originalStart + t.originalLength >= n.originalStart || t.modifiedStart + t.modifiedLength >= n.modifiedStart) {
				const s = t.originalStart;
				let i = t.originalLength;
				const o = t.modifiedStart;
				let l = t.modifiedLength;
				return t.originalStart + t.originalLength >= n.originalStart && (i = n.originalStart + n.originalLength - t.originalStart), t.modifiedStart + t.modifiedLength >= n.modifiedStart && (l = n.modifiedStart + n.modifiedLength - t.modifiedStart), r[0] = new Pe(s, i, o, l), !0;
			} else return r[0] = null, !1;
		}
		ClipDiagonalBound(t, n, r, s) {
			if (t >= 0 && t < s) return t;
			const i = r, o = s - r - 1, l = n % 2 === 0;
			return t < 0 ? l === (i % 2 === 0) ? 0 : 1 : l === (o % 2 === 0) ? s - 1 : s - 2;
		}
	}, z = class Qe {
		constructor(t, n) {
			this.lineNumber = t, this.column = n;
		}
		with(t = this.lineNumber, n = this.column) {
			return t === this.lineNumber && n === this.column ? this : new Qe(t, n);
		}
		delta(t = 0, n = 0) {
			return this.with(Math.max(1, this.lineNumber + t), Math.max(1, this.column + n));
		}
		equals(t) {
			return Qe.equals(this, t);
		}
		static equals(t, n) {
			return !t && !n ? !0 : !!t && !!n && t.lineNumber === n.lineNumber && t.column === n.column;
		}
		isBefore(t) {
			return Qe.isBefore(this, t);
		}
		static isBefore(t, n) {
			return t.lineNumber < n.lineNumber ? !0 : n.lineNumber < t.lineNumber ? !1 : t.column < n.column;
		}
		isBeforeOrEqual(t) {
			return Qe.isBeforeOrEqual(this, t);
		}
		static isBeforeOrEqual(t, n) {
			return t.lineNumber < n.lineNumber ? !0 : n.lineNumber < t.lineNumber ? !1 : t.column <= n.column;
		}
		static compare(t, n) {
			const r = t.lineNumber | 0, s = n.lineNumber | 0;
			return r === s ? (t.column | 0) - (n.column | 0) : r - s;
		}
		clone() {
			return new Qe(this.lineNumber, this.column);
		}
		toString() {
			return "(" + this.lineNumber + "," + this.column + ")";
		}
		static lift(t) {
			return new Qe(t.lineNumber, t.column);
		}
		static isIPosition(t) {
			return !!t && typeof t.lineNumber == "number" && typeof t.column == "number";
		}
		toJSON() {
			return {
				lineNumber: this.lineNumber,
				column: this.column
			};
		}
	}, B = class Y {
		constructor(t, n, r, s) {
			t > r || t === r && n > s ? (this.startLineNumber = r, this.startColumn = s, this.endLineNumber = t, this.endColumn = n) : (this.startLineNumber = t, this.startColumn = n, this.endLineNumber = r, this.endColumn = s);
		}
		isEmpty() {
			return Y.isEmpty(this);
		}
		static isEmpty(t) {
			return t.startLineNumber === t.endLineNumber && t.startColumn === t.endColumn;
		}
		containsPosition(t) {
			return Y.containsPosition(this, t);
		}
		static containsPosition(t, n) {
			return !(n.lineNumber < t.startLineNumber || n.lineNumber > t.endLineNumber || n.lineNumber === t.startLineNumber && n.column < t.startColumn || n.lineNumber === t.endLineNumber && n.column > t.endColumn);
		}
		static strictContainsPosition(t, n) {
			return !(n.lineNumber < t.startLineNumber || n.lineNumber > t.endLineNumber || n.lineNumber === t.startLineNumber && n.column <= t.startColumn || n.lineNumber === t.endLineNumber && n.column >= t.endColumn);
		}
		containsRange(t) {
			return Y.containsRange(this, t);
		}
		static containsRange(t, n) {
			return !(n.startLineNumber < t.startLineNumber || n.endLineNumber < t.startLineNumber || n.startLineNumber > t.endLineNumber || n.endLineNumber > t.endLineNumber || n.startLineNumber === t.startLineNumber && n.startColumn < t.startColumn || n.endLineNumber === t.endLineNumber && n.endColumn > t.endColumn);
		}
		strictContainsRange(t) {
			return Y.strictContainsRange(this, t);
		}
		static strictContainsRange(t, n) {
			return !(n.startLineNumber < t.startLineNumber || n.endLineNumber < t.startLineNumber || n.startLineNumber > t.endLineNumber || n.endLineNumber > t.endLineNumber || n.startLineNumber === t.startLineNumber && n.startColumn <= t.startColumn || n.endLineNumber === t.endLineNumber && n.endColumn >= t.endColumn);
		}
		plusRange(t) {
			return Y.plusRange(this, t);
		}
		static plusRange(t, n) {
			let r, s, i, o;
			return n.startLineNumber < t.startLineNumber ? (r = n.startLineNumber, s = n.startColumn) : n.startLineNumber === t.startLineNumber ? (r = n.startLineNumber, s = Math.min(n.startColumn, t.startColumn)) : (r = t.startLineNumber, s = t.startColumn), n.endLineNumber > t.endLineNumber ? (i = n.endLineNumber, o = n.endColumn) : n.endLineNumber === t.endLineNumber ? (i = n.endLineNumber, o = Math.max(n.endColumn, t.endColumn)) : (i = t.endLineNumber, o = t.endColumn), new Y(r, s, i, o);
		}
		intersectRanges(t) {
			return Y.intersectRanges(this, t);
		}
		static intersectRanges(t, n) {
			let r = t.startLineNumber, s = t.startColumn, i = t.endLineNumber, o = t.endColumn;
			const l = n.startLineNumber, u = n.startColumn, c = n.endLineNumber, h = n.endColumn;
			return r < l ? (r = l, s = u) : r === l && (s = Math.max(s, u)), i > c ? (i = c, o = h) : i === c && (o = Math.min(o, h)), r > i || r === i && s > o ? null : new Y(r, s, i, o);
		}
		equalsRange(t) {
			return Y.equalsRange(this, t);
		}
		static equalsRange(t, n) {
			return !t && !n ? !0 : !!t && !!n && t.startLineNumber === n.startLineNumber && t.startColumn === n.startColumn && t.endLineNumber === n.endLineNumber && t.endColumn === n.endColumn;
		}
		getEndPosition() {
			return Y.getEndPosition(this);
		}
		static getEndPosition(t) {
			return new z(t.endLineNumber, t.endColumn);
		}
		getStartPosition() {
			return Y.getStartPosition(this);
		}
		static getStartPosition(t) {
			return new z(t.startLineNumber, t.startColumn);
		}
		toString() {
			return "[" + this.startLineNumber + "," + this.startColumn + " -> " + this.endLineNumber + "," + this.endColumn + "]";
		}
		setEndPosition(t, n) {
			return new Y(this.startLineNumber, this.startColumn, t, n);
		}
		setStartPosition(t, n) {
			return new Y(t, n, this.endLineNumber, this.endColumn);
		}
		collapseToStart() {
			return Y.collapseToStart(this);
		}
		static collapseToStart(t) {
			return new Y(t.startLineNumber, t.startColumn, t.startLineNumber, t.startColumn);
		}
		collapseToEnd() {
			return Y.collapseToEnd(this);
		}
		static collapseToEnd(t) {
			return new Y(t.endLineNumber, t.endColumn, t.endLineNumber, t.endColumn);
		}
		delta(t) {
			return new Y(this.startLineNumber + t, this.startColumn, this.endLineNumber + t, this.endColumn);
		}
		isSingleLine() {
			return this.startLineNumber === this.endLineNumber;
		}
		static fromPositions(t, n = t) {
			return new Y(t.lineNumber, t.column, n.lineNumber, n.column);
		}
		static lift(t) {
			return t ? new Y(t.startLineNumber, t.startColumn, t.endLineNumber, t.endColumn) : null;
		}
		static isIRange(t) {
			return !!t && typeof t.startLineNumber == "number" && typeof t.startColumn == "number" && typeof t.endLineNumber == "number" && typeof t.endColumn == "number";
		}
		static areIntersectingOrTouching(t, n) {
			return !(t.endLineNumber < n.startLineNumber || t.endLineNumber === n.startLineNumber && t.endColumn < n.startColumn || n.endLineNumber < t.startLineNumber || n.endLineNumber === t.startLineNumber && n.endColumn < t.startColumn);
		}
		static areIntersecting(t, n) {
			return !(t.endLineNumber < n.startLineNumber || t.endLineNumber === n.startLineNumber && t.endColumn <= n.startColumn || n.endLineNumber < t.startLineNumber || n.endLineNumber === t.startLineNumber && n.endColumn <= t.startColumn);
		}
		static areOnlyIntersecting(t, n) {
			return !(t.endLineNumber < n.startLineNumber - 1 || t.endLineNumber === n.startLineNumber && t.endColumn < n.startColumn - 1 || n.endLineNumber < t.startLineNumber - 1 || n.endLineNumber === t.startLineNumber && n.endColumn < t.startColumn - 1);
		}
		static compareRangesUsingStarts(t, n) {
			if (t && n) {
				const r = t.startLineNumber | 0, s = n.startLineNumber | 0;
				if (r === s) {
					const i = t.startColumn | 0, o = n.startColumn | 0;
					if (i === o) {
						const l = t.endLineNumber | 0, u = n.endLineNumber | 0;
						return l === u ? (t.endColumn | 0) - (n.endColumn | 0) : l - u;
					}
					return i - o;
				}
				return r - s;
			}
			return (t ? 1 : 0) - (n ? 1 : 0);
		}
		static compareRangesUsingEnds(t, n) {
			return t.endLineNumber === n.endLineNumber ? t.endColumn === n.endColumn ? t.startLineNumber === n.startLineNumber ? t.startColumn - n.startColumn : t.startLineNumber - n.startLineNumber : t.endColumn - n.endColumn : t.endLineNumber - n.endLineNumber;
		}
		static spansMultipleLines(t) {
			return t.endLineNumber > t.startLineNumber;
		}
		toJSON() {
			return this;
		}
	};
	function _s(e) {
		return e < 0 ? 0 : e > 255 ? 255 : e | 0;
	}
	function st(e) {
		return e < 0 ? 0 : e > 4294967295 ? 4294967295 : e | 0;
	}
	var ko = class wa {
		constructor(t) {
			const n = _s(t);
			this._defaultValue = n, this._asciiMap = wa._createAsciiMap(n), this._map = /* @__PURE__ */ new Map();
		}
		static _createAsciiMap(t) {
			const n = /* @__PURE__ */ new Uint8Array(256);
			return n.fill(t), n;
		}
		set(t, n) {
			const r = _s(n);
			t >= 0 && t < 256 ? this._asciiMap[t] = r : this._map.set(t, r);
		}
		get(t) {
			return t >= 0 && t < 256 ? this._asciiMap[t] : this._map.get(t) || this._defaultValue;
		}
		clear() {
			this._asciiMap.fill(this._defaultValue), this._map.clear();
		}
	}, To = class {
		constructor(e, t, n) {
			const r = new Uint8Array(e * t);
			for (let s = 0, i = e * t; s < i; s++) r[s] = n;
			this._data = r, this.rows = e, this.cols = t;
		}
		get(e, t) {
			return this._data[e * this.cols + t];
		}
		set(e, t, n) {
			this._data[e * this.cols + t] = n;
		}
	}, Po = class {
		constructor(e) {
			let t = 0, n = 0;
			for (let s = 0, i = e.length; s < i; s++) {
				const [o, l, u] = e[s];
				l > t && (t = l), o > n && (n = o), u > n && (n = u);
			}
			t++, n++;
			const r = new To(n, t, 0);
			for (let s = 0, i = e.length; s < i; s++) {
				const [o, l, u] = e[s];
				r.set(o, l, u);
			}
			this._states = r, this._maxCharCode = t;
		}
		nextState(e, t) {
			return t < 0 || t >= this._maxCharCode ? 0 : this._states.get(e, t);
		}
	};
	let jn = null;
	function Do() {
		return jn === null && (jn = new Po([
			[
				1,
				104,
				2
			],
			[
				1,
				72,
				2
			],
			[
				1,
				102,
				6
			],
			[
				1,
				70,
				6
			],
			[
				2,
				116,
				3
			],
			[
				2,
				84,
				3
			],
			[
				3,
				116,
				4
			],
			[
				3,
				84,
				4
			],
			[
				4,
				112,
				5
			],
			[
				4,
				80,
				5
			],
			[
				5,
				115,
				9
			],
			[
				5,
				83,
				9
			],
			[
				5,
				58,
				10
			],
			[
				6,
				105,
				7
			],
			[
				6,
				73,
				7
			],
			[
				7,
				108,
				8
			],
			[
				7,
				76,
				8
			],
			[
				8,
				101,
				9
			],
			[
				8,
				69,
				9
			],
			[
				9,
				58,
				10
			],
			[
				10,
				47,
				11
			],
			[
				11,
				47,
				12
			]
		])), jn;
	}
	let At = null;
	function Io() {
		if (At === null) {
			At = new ko(0);
			const e = ` 	<>'"、。｡､，．：；‘〈「『〔（［｛｢｣｝］）〕』」〉’｀～…|`;
			for (let n = 0; n < 36; n++) At.set(e.charCodeAt(n), 1);
			const t = ".,;:";
			for (let n = 0; n < 4; n++) At.set(t.charCodeAt(n), 2);
		}
		return At;
	}
	var Fo = class Vr {
		static _createLink(t, n, r, s, i) {
			let o = i - 1;
			do {
				const l = n.charCodeAt(o);
				if (t.get(l) !== 2) break;
				o--;
			} while (o > s);
			if (s > 0) {
				const l = n.charCodeAt(s - 1), u = n.charCodeAt(o);
				(l === 40 && u === 41 || l === 91 && u === 93 || l === 123 && u === 125) && o--;
			}
			return {
				range: {
					startLineNumber: r,
					startColumn: s + 1,
					endLineNumber: r,
					endColumn: o + 2
				},
				url: n.substring(s, o + 1)
			};
		}
		static computeLinks(t, n = Do()) {
			const r = Io(), s = [];
			for (let i = 1, o = t.getLineCount(); i <= o; i++) {
				const l = t.getLineContent(i), u = l.length;
				let c = 0, h = 0, m = 0, g = 1, f = !1, d = !1, p = !1, y = !1;
				for (; c < u;) {
					let v = !1;
					const L = l.charCodeAt(c);
					if (g === 13) {
						let b;
						switch (L) {
							case 40:
								f = !0, b = 0;
								break;
							case 41:
								b = f ? 0 : 1;
								break;
							case 91:
								p = !0, d = !0, b = 0;
								break;
							case 93:
								p = !1, b = d ? 0 : 1;
								break;
							case 123:
								y = !0, b = 0;
								break;
							case 125:
								b = y ? 0 : 1;
								break;
							case 39:
							case 34:
							case 96:
								m === L ? b = 1 : m === 39 || m === 34 || m === 96 ? b = 0 : b = 1;
								break;
							case 42:
								b = m === 42 ? 1 : 0;
								break;
							case 32:
								b = p ? 0 : 1;
								break;
							default: b = r.get(L);
						}
						b === 1 && (s.push(Vr._createLink(r, l, i, h, c)), v = !0);
					} else if (g === 12) {
						let b;
						L === 91 ? (d = !0, b = 0) : b = r.get(L), b === 1 ? v = !0 : g = 13;
					} else g = n.nextState(g, L), g === 0 && (v = !0);
					v && (g = 1, f = !1, d = !1, y = !1, h = c + 1, m = L), c++;
				}
				g === 13 && s.push(Vr._createLink(r, l, i, h, u));
			}
			return s;
		}
	};
	function qo(e) {
		return !e || typeof e.getLineCount != "function" || typeof e.getLineContent != "function" ? [] : Fo.computeLinks(e);
	}
	var Gn, Ns = class {
		constructor() {
			this._defaultValueSet = [
				["true", "false"],
				["True", "False"],
				[
					"Private",
					"Public",
					"Friend",
					"ReadOnly",
					"Partial",
					"Protected",
					"WriteOnly"
				],
				[
					"public",
					"protected",
					"private"
				]
			];
		}
		navigateValueSet(e, t, n, r, s) {
			if (e && t) {
				const i = this.doNavigateValueSet(t, s);
				if (i) return {
					range: e,
					value: i
				};
			}
			if (n && r) {
				const i = this.doNavigateValueSet(r, s);
				if (i) return {
					range: n,
					value: i
				};
			}
			return null;
		}
		doNavigateValueSet(e, t) {
			const n = this.numberReplace(e, t);
			return n !== null ? n : this.textReplace(e, t);
		}
		numberReplace(e, t) {
			const n = Math.pow(10, e.length - (e.lastIndexOf(".") + 1));
			let r = Number(e);
			const s = parseFloat(e);
			return !isNaN(r) && !isNaN(s) && r === s ? r === 0 && !t ? null : (r = Math.floor(r * n), r += t ? n : -n, String(r / n)) : null;
		}
		textReplace(e, t) {
			return this.valueSetsReplace(this._defaultValueSet, e, t);
		}
		valueSetsReplace(e, t, n) {
			let r = null;
			for (let s = 0, i = e.length; r === null && s < i; s++) r = this.valueSetReplace(e[s], t, n);
			return r;
		}
		valueSetReplace(e, t, n) {
			let r = e.indexOf(t);
			return r >= 0 ? (r += n ? 1 : -1, r < 0 ? r = e.length - 1 : r %= e.length, e[r]) : null;
		}
	};
	Gn = Ns, Gn.INSTANCE = new Gn();
	const Rs = Object.freeze(function(e, t) {
		const n = setTimeout(e.bind(t), 0);
		return { dispose() {
			clearTimeout(n);
		} };
	});
	var sn;
	(function(e) {
		function t(i) {
			return i === e.None || i === e.Cancelled || i instanceof Mt ? !0 : !i || typeof i != "object" ? !1 : typeof i.isCancellationRequested == "boolean" && typeof i.onCancellationRequested == "function";
		}
		e.isCancellationToken = t, e.None = Object.freeze({
			isCancellationRequested: !1,
			onCancellationRequested: Et.None
		}), e.Cancelled = Object.freeze({
			isCancellationRequested: !0,
			onCancellationRequested: Rs
		});
		function n(i) {
			if (i.isCancellationRequested) throw new Nt();
		}
		e.throwIfCanceled = n;
		function r(i, o) {
			if (i.some((h) => h.isCancellationRequested)) return e.Cancelled;
			const l = [...new Set(i.filter((h) => h !== e.None))];
			if (l.length < 2) return l[0] ?? e.None;
			const u = new Ss();
			o.add(Ke(() => {
				u.token.isCancellationRequested || u.dispose();
			}));
			const c = o.add(new St());
			for (const h of l) c.add(h.onCancellationRequested(() => {
				c.dispose(), u.cancel();
			}));
			return u.token;
		}
		e.any = r;
		function s(i, o) {
			if (i.aborted) return e.Cancelled;
			const l = o.add(new Mt());
			return o.add(Et.once(Et.fromDOMEventEmitter(i, "abort"))(() => l.cancel())), l;
		}
		e.fromAbortSignal = s, e.toAbortSignal = (i, o) => {
			if (i === e.None) return new AbortController().signal;
			if (i.isCancellationRequested) return AbortSignal.abort(new Nt());
			const l = new AbortController();
			return o.add(i.onCancellationRequested(() => l.abort(new Nt()))), l.signal;
		};
	})(sn || (sn = {}));
	var Mt = class {
		constructor() {
			this._isCancelled = !1, this._emitter = null;
		}
		cancel() {
			this._isCancelled || (this._isCancelled = !0, this._emitter && (this._emitter.fire(void 0), this.dispose()));
		}
		get isCancellationRequested() {
			return this._isCancelled;
		}
		get onCancellationRequested() {
			return this._isCancelled ? Rs : (this._emitter || (this._emitter = new ve()), this._emitter.event);
		}
		dispose() {
			this._emitter && (this._emitter.dispose(), this._emitter = null);
		}
	}, Ss = class {
		constructor(e) {
			this._token = void 0, this._parentListener = void 0, this._parentListener = e && e.onCancellationRequested(this.cancel, this);
		}
		get token() {
			return this._token || (this._token = new Mt()), this._token;
		}
		cancel() {
			this._token ? this._token instanceof Mt && this._token.cancel() : this._token = sn.Cancelled;
		}
		dispose(e = !1) {
			e && this.cancel(), this._parentListener?.dispose(), this._token ? this._token instanceof Mt && this._token.dispose() : this._token = sn.None;
		}
	}, Xn = class {
		constructor() {
			this._keyCodeToStr = [], this._strToKeyCode = Object.create(null);
		}
		define(e, t) {
			this._keyCodeToStr[e] = t, this._strToKeyCode[t.toLowerCase()] = e;
		}
		keyCodeToStr(e) {
			return this._keyCodeToStr[e];
		}
		strToKeyCode(e) {
			return this._strToKeyCode[e.toLowerCase()] || 0;
		}
	};
	const an = new Xn(), Qn = new Xn(), Yn = new Xn(), Bo = new Array(230), Vo = Object.create(null), $o = Object.create(null), xs = [];
	for (let e = 0; e <= 193; e++) xs[e] = -1;
	(function() {
		const t = [
			[
				1,
				0,
				"None",
				0,
				"unknown",
				0,
				"VK_UNKNOWN",
				"",
				""
			],
			[
				1,
				1,
				"Hyper",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				2,
				"Super",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				3,
				"Fn",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				4,
				"FnLock",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				5,
				"Suspend",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				6,
				"Resume",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				7,
				"Turbo",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				8,
				"Sleep",
				0,
				"",
				0,
				"VK_SLEEP",
				"",
				""
			],
			[
				1,
				9,
				"WakeUp",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				0,
				10,
				"KeyA",
				31,
				"A",
				65,
				"VK_A",
				"",
				""
			],
			[
				0,
				11,
				"KeyB",
				32,
				"B",
				66,
				"VK_B",
				"",
				""
			],
			[
				0,
				12,
				"KeyC",
				33,
				"C",
				67,
				"VK_C",
				"",
				""
			],
			[
				0,
				13,
				"KeyD",
				34,
				"D",
				68,
				"VK_D",
				"",
				""
			],
			[
				0,
				14,
				"KeyE",
				35,
				"E",
				69,
				"VK_E",
				"",
				""
			],
			[
				0,
				15,
				"KeyF",
				36,
				"F",
				70,
				"VK_F",
				"",
				""
			],
			[
				0,
				16,
				"KeyG",
				37,
				"G",
				71,
				"VK_G",
				"",
				""
			],
			[
				0,
				17,
				"KeyH",
				38,
				"H",
				72,
				"VK_H",
				"",
				""
			],
			[
				0,
				18,
				"KeyI",
				39,
				"I",
				73,
				"VK_I",
				"",
				""
			],
			[
				0,
				19,
				"KeyJ",
				40,
				"J",
				74,
				"VK_J",
				"",
				""
			],
			[
				0,
				20,
				"KeyK",
				41,
				"K",
				75,
				"VK_K",
				"",
				""
			],
			[
				0,
				21,
				"KeyL",
				42,
				"L",
				76,
				"VK_L",
				"",
				""
			],
			[
				0,
				22,
				"KeyM",
				43,
				"M",
				77,
				"VK_M",
				"",
				""
			],
			[
				0,
				23,
				"KeyN",
				44,
				"N",
				78,
				"VK_N",
				"",
				""
			],
			[
				0,
				24,
				"KeyO",
				45,
				"O",
				79,
				"VK_O",
				"",
				""
			],
			[
				0,
				25,
				"KeyP",
				46,
				"P",
				80,
				"VK_P",
				"",
				""
			],
			[
				0,
				26,
				"KeyQ",
				47,
				"Q",
				81,
				"VK_Q",
				"",
				""
			],
			[
				0,
				27,
				"KeyR",
				48,
				"R",
				82,
				"VK_R",
				"",
				""
			],
			[
				0,
				28,
				"KeyS",
				49,
				"S",
				83,
				"VK_S",
				"",
				""
			],
			[
				0,
				29,
				"KeyT",
				50,
				"T",
				84,
				"VK_T",
				"",
				""
			],
			[
				0,
				30,
				"KeyU",
				51,
				"U",
				85,
				"VK_U",
				"",
				""
			],
			[
				0,
				31,
				"KeyV",
				52,
				"V",
				86,
				"VK_V",
				"",
				""
			],
			[
				0,
				32,
				"KeyW",
				53,
				"W",
				87,
				"VK_W",
				"",
				""
			],
			[
				0,
				33,
				"KeyX",
				54,
				"X",
				88,
				"VK_X",
				"",
				""
			],
			[
				0,
				34,
				"KeyY",
				55,
				"Y",
				89,
				"VK_Y",
				"",
				""
			],
			[
				0,
				35,
				"KeyZ",
				56,
				"Z",
				90,
				"VK_Z",
				"",
				""
			],
			[
				0,
				36,
				"Digit1",
				22,
				"1",
				49,
				"VK_1",
				"",
				""
			],
			[
				0,
				37,
				"Digit2",
				23,
				"2",
				50,
				"VK_2",
				"",
				""
			],
			[
				0,
				38,
				"Digit3",
				24,
				"3",
				51,
				"VK_3",
				"",
				""
			],
			[
				0,
				39,
				"Digit4",
				25,
				"4",
				52,
				"VK_4",
				"",
				""
			],
			[
				0,
				40,
				"Digit5",
				26,
				"5",
				53,
				"VK_5",
				"",
				""
			],
			[
				0,
				41,
				"Digit6",
				27,
				"6",
				54,
				"VK_6",
				"",
				""
			],
			[
				0,
				42,
				"Digit7",
				28,
				"7",
				55,
				"VK_7",
				"",
				""
			],
			[
				0,
				43,
				"Digit8",
				29,
				"8",
				56,
				"VK_8",
				"",
				""
			],
			[
				0,
				44,
				"Digit9",
				30,
				"9",
				57,
				"VK_9",
				"",
				""
			],
			[
				0,
				45,
				"Digit0",
				21,
				"0",
				48,
				"VK_0",
				"",
				""
			],
			[
				1,
				46,
				"Enter",
				3,
				"Enter",
				13,
				"VK_RETURN",
				"",
				""
			],
			[
				1,
				47,
				"Escape",
				9,
				"Escape",
				27,
				"VK_ESCAPE",
				"",
				""
			],
			[
				1,
				48,
				"Backspace",
				1,
				"Backspace",
				8,
				"VK_BACK",
				"",
				""
			],
			[
				1,
				49,
				"Tab",
				2,
				"Tab",
				9,
				"VK_TAB",
				"",
				""
			],
			[
				1,
				50,
				"Space",
				10,
				"Space",
				32,
				"VK_SPACE",
				"",
				""
			],
			[
				0,
				51,
				"Minus",
				88,
				"-",
				189,
				"VK_OEM_MINUS",
				"-",
				"OEM_MINUS"
			],
			[
				0,
				52,
				"Equal",
				86,
				"=",
				187,
				"VK_OEM_PLUS",
				"=",
				"OEM_PLUS"
			],
			[
				0,
				53,
				"BracketLeft",
				92,
				"[",
				219,
				"VK_OEM_4",
				"[",
				"OEM_4"
			],
			[
				0,
				54,
				"BracketRight",
				94,
				"]",
				221,
				"VK_OEM_6",
				"]",
				"OEM_6"
			],
			[
				0,
				55,
				"Backslash",
				93,
				"\\",
				220,
				"VK_OEM_5",
				"\\",
				"OEM_5"
			],
			[
				0,
				56,
				"IntlHash",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				0,
				57,
				"Semicolon",
				85,
				";",
				186,
				"VK_OEM_1",
				";",
				"OEM_1"
			],
			[
				0,
				58,
				"Quote",
				95,
				"'",
				222,
				"VK_OEM_7",
				"'",
				"OEM_7"
			],
			[
				0,
				59,
				"Backquote",
				91,
				"`",
				192,
				"VK_OEM_3",
				"`",
				"OEM_3"
			],
			[
				0,
				60,
				"Comma",
				87,
				",",
				188,
				"VK_OEM_COMMA",
				",",
				"OEM_COMMA"
			],
			[
				0,
				61,
				"Period",
				89,
				".",
				190,
				"VK_OEM_PERIOD",
				".",
				"OEM_PERIOD"
			],
			[
				0,
				62,
				"Slash",
				90,
				"/",
				191,
				"VK_OEM_2",
				"/",
				"OEM_2"
			],
			[
				1,
				63,
				"CapsLock",
				8,
				"CapsLock",
				20,
				"VK_CAPITAL",
				"",
				""
			],
			[
				1,
				64,
				"F1",
				59,
				"F1",
				112,
				"VK_F1",
				"",
				""
			],
			[
				1,
				65,
				"F2",
				60,
				"F2",
				113,
				"VK_F2",
				"",
				""
			],
			[
				1,
				66,
				"F3",
				61,
				"F3",
				114,
				"VK_F3",
				"",
				""
			],
			[
				1,
				67,
				"F4",
				62,
				"F4",
				115,
				"VK_F4",
				"",
				""
			],
			[
				1,
				68,
				"F5",
				63,
				"F5",
				116,
				"VK_F5",
				"",
				""
			],
			[
				1,
				69,
				"F6",
				64,
				"F6",
				117,
				"VK_F6",
				"",
				""
			],
			[
				1,
				70,
				"F7",
				65,
				"F7",
				118,
				"VK_F7",
				"",
				""
			],
			[
				1,
				71,
				"F8",
				66,
				"F8",
				119,
				"VK_F8",
				"",
				""
			],
			[
				1,
				72,
				"F9",
				67,
				"F9",
				120,
				"VK_F9",
				"",
				""
			],
			[
				1,
				73,
				"F10",
				68,
				"F10",
				121,
				"VK_F10",
				"",
				""
			],
			[
				1,
				74,
				"F11",
				69,
				"F11",
				122,
				"VK_F11",
				"",
				""
			],
			[
				1,
				75,
				"F12",
				70,
				"F12",
				123,
				"VK_F12",
				"",
				""
			],
			[
				1,
				76,
				"PrintScreen",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				77,
				"ScrollLock",
				84,
				"ScrollLock",
				145,
				"VK_SCROLL",
				"",
				""
			],
			[
				1,
				78,
				"Pause",
				7,
				"PauseBreak",
				19,
				"VK_PAUSE",
				"",
				""
			],
			[
				1,
				79,
				"Insert",
				19,
				"Insert",
				45,
				"VK_INSERT",
				"",
				""
			],
			[
				1,
				80,
				"Home",
				14,
				"Home",
				36,
				"VK_HOME",
				"",
				""
			],
			[
				1,
				81,
				"PageUp",
				11,
				"PageUp",
				33,
				"VK_PRIOR",
				"",
				""
			],
			[
				1,
				82,
				"Delete",
				20,
				"Del",
				46,
				"VK_DELETE",
				"Delete",
				""
			],
			[
				1,
				83,
				"End",
				13,
				"End",
				35,
				"VK_END",
				"",
				""
			],
			[
				1,
				84,
				"PageDown",
				12,
				"PageDown",
				34,
				"VK_NEXT",
				"",
				""
			],
			[
				1,
				85,
				"ArrowRight",
				17,
				"RightArrow",
				39,
				"VK_RIGHT",
				"Right",
				""
			],
			[
				1,
				86,
				"ArrowLeft",
				15,
				"LeftArrow",
				37,
				"VK_LEFT",
				"Left",
				""
			],
			[
				1,
				87,
				"ArrowDown",
				18,
				"DownArrow",
				40,
				"VK_DOWN",
				"Down",
				""
			],
			[
				1,
				88,
				"ArrowUp",
				16,
				"UpArrow",
				38,
				"VK_UP",
				"Up",
				""
			],
			[
				1,
				89,
				"NumLock",
				83,
				"NumLock",
				144,
				"VK_NUMLOCK",
				"",
				""
			],
			[
				1,
				90,
				"NumpadDivide",
				113,
				"NumPad_Divide",
				111,
				"VK_DIVIDE",
				"",
				""
			],
			[
				1,
				91,
				"NumpadMultiply",
				108,
				"NumPad_Multiply",
				106,
				"VK_MULTIPLY",
				"",
				""
			],
			[
				1,
				92,
				"NumpadSubtract",
				111,
				"NumPad_Subtract",
				109,
				"VK_SUBTRACT",
				"",
				""
			],
			[
				1,
				93,
				"NumpadAdd",
				109,
				"NumPad_Add",
				107,
				"VK_ADD",
				"",
				""
			],
			[
				1,
				94,
				"NumpadEnter",
				3,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				95,
				"Numpad1",
				99,
				"NumPad1",
				97,
				"VK_NUMPAD1",
				"",
				""
			],
			[
				1,
				96,
				"Numpad2",
				100,
				"NumPad2",
				98,
				"VK_NUMPAD2",
				"",
				""
			],
			[
				1,
				97,
				"Numpad3",
				101,
				"NumPad3",
				99,
				"VK_NUMPAD3",
				"",
				""
			],
			[
				1,
				98,
				"Numpad4",
				102,
				"NumPad4",
				100,
				"VK_NUMPAD4",
				"",
				""
			],
			[
				1,
				99,
				"Numpad5",
				103,
				"NumPad5",
				101,
				"VK_NUMPAD5",
				"",
				""
			],
			[
				1,
				100,
				"Numpad6",
				104,
				"NumPad6",
				102,
				"VK_NUMPAD6",
				"",
				""
			],
			[
				1,
				101,
				"Numpad7",
				105,
				"NumPad7",
				103,
				"VK_NUMPAD7",
				"",
				""
			],
			[
				1,
				102,
				"Numpad8",
				106,
				"NumPad8",
				104,
				"VK_NUMPAD8",
				"",
				""
			],
			[
				1,
				103,
				"Numpad9",
				107,
				"NumPad9",
				105,
				"VK_NUMPAD9",
				"",
				""
			],
			[
				1,
				104,
				"Numpad0",
				98,
				"NumPad0",
				96,
				"VK_NUMPAD0",
				"",
				""
			],
			[
				1,
				105,
				"NumpadDecimal",
				112,
				"NumPad_Decimal",
				110,
				"VK_DECIMAL",
				"",
				""
			],
			[
				0,
				106,
				"IntlBackslash",
				97,
				"OEM_102",
				226,
				"VK_OEM_102",
				"",
				""
			],
			[
				1,
				107,
				"ContextMenu",
				58,
				"ContextMenu",
				93,
				"",
				"",
				""
			],
			[
				1,
				108,
				"Power",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				109,
				"NumpadEqual",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				110,
				"F13",
				71,
				"F13",
				124,
				"VK_F13",
				"",
				""
			],
			[
				1,
				111,
				"F14",
				72,
				"F14",
				125,
				"VK_F14",
				"",
				""
			],
			[
				1,
				112,
				"F15",
				73,
				"F15",
				126,
				"VK_F15",
				"",
				""
			],
			[
				1,
				113,
				"F16",
				74,
				"F16",
				127,
				"VK_F16",
				"",
				""
			],
			[
				1,
				114,
				"F17",
				75,
				"F17",
				128,
				"VK_F17",
				"",
				""
			],
			[
				1,
				115,
				"F18",
				76,
				"F18",
				129,
				"VK_F18",
				"",
				""
			],
			[
				1,
				116,
				"F19",
				77,
				"F19",
				130,
				"VK_F19",
				"",
				""
			],
			[
				1,
				117,
				"F20",
				78,
				"F20",
				131,
				"VK_F20",
				"",
				""
			],
			[
				1,
				118,
				"F21",
				79,
				"F21",
				132,
				"VK_F21",
				"",
				""
			],
			[
				1,
				119,
				"F22",
				80,
				"F22",
				133,
				"VK_F22",
				"",
				""
			],
			[
				1,
				120,
				"F23",
				81,
				"F23",
				134,
				"VK_F23",
				"",
				""
			],
			[
				1,
				121,
				"F24",
				82,
				"F24",
				135,
				"VK_F24",
				"",
				""
			],
			[
				1,
				122,
				"Open",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				123,
				"Help",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				124,
				"Select",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				125,
				"Again",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				126,
				"Undo",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				127,
				"Cut",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				128,
				"Copy",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				129,
				"Paste",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				130,
				"Find",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				131,
				"AudioVolumeMute",
				117,
				"AudioVolumeMute",
				173,
				"VK_VOLUME_MUTE",
				"",
				""
			],
			[
				1,
				132,
				"AudioVolumeUp",
				118,
				"AudioVolumeUp",
				175,
				"VK_VOLUME_UP",
				"",
				""
			],
			[
				1,
				133,
				"AudioVolumeDown",
				119,
				"AudioVolumeDown",
				174,
				"VK_VOLUME_DOWN",
				"",
				""
			],
			[
				1,
				134,
				"NumpadComma",
				110,
				"NumPad_Separator",
				108,
				"VK_SEPARATOR",
				"",
				""
			],
			[
				0,
				135,
				"IntlRo",
				115,
				"ABNT_C1",
				193,
				"VK_ABNT_C1",
				"",
				""
			],
			[
				1,
				136,
				"KanaMode",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				0,
				137,
				"IntlYen",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				138,
				"Convert",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				139,
				"NonConvert",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				140,
				"Lang1",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				141,
				"Lang2",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				142,
				"Lang3",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				143,
				"Lang4",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				144,
				"Lang5",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				145,
				"Abort",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				146,
				"Props",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				147,
				"NumpadParenLeft",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				148,
				"NumpadParenRight",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				149,
				"NumpadBackspace",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				150,
				"NumpadMemoryStore",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				151,
				"NumpadMemoryRecall",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				152,
				"NumpadMemoryClear",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				153,
				"NumpadMemoryAdd",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				154,
				"NumpadMemorySubtract",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				155,
				"NumpadClear",
				131,
				"Clear",
				12,
				"VK_CLEAR",
				"",
				""
			],
			[
				1,
				156,
				"NumpadClearEntry",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				0,
				"",
				5,
				"Ctrl",
				17,
				"VK_CONTROL",
				"",
				""
			],
			[
				1,
				0,
				"",
				4,
				"Shift",
				16,
				"VK_SHIFT",
				"",
				""
			],
			[
				1,
				0,
				"",
				6,
				"Alt",
				18,
				"VK_MENU",
				"",
				""
			],
			[
				1,
				0,
				"",
				57,
				"Meta",
				91,
				"VK_COMMAND",
				"",
				""
			],
			[
				1,
				157,
				"ControlLeft",
				5,
				"",
				0,
				"VK_LCONTROL",
				"",
				""
			],
			[
				1,
				158,
				"ShiftLeft",
				4,
				"",
				0,
				"VK_LSHIFT",
				"",
				""
			],
			[
				1,
				159,
				"AltLeft",
				6,
				"",
				0,
				"VK_LMENU",
				"",
				""
			],
			[
				1,
				160,
				"MetaLeft",
				57,
				"",
				0,
				"VK_LWIN",
				"",
				""
			],
			[
				1,
				161,
				"ControlRight",
				5,
				"",
				0,
				"VK_RCONTROL",
				"",
				""
			],
			[
				1,
				162,
				"ShiftRight",
				4,
				"",
				0,
				"VK_RSHIFT",
				"",
				""
			],
			[
				1,
				163,
				"AltRight",
				6,
				"",
				0,
				"VK_RMENU",
				"",
				""
			],
			[
				1,
				164,
				"MetaRight",
				57,
				"",
				0,
				"VK_RWIN",
				"",
				""
			],
			[
				1,
				165,
				"BrightnessUp",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				166,
				"BrightnessDown",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				167,
				"MediaPlay",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				168,
				"MediaRecord",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				169,
				"MediaFastForward",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				170,
				"MediaRewind",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				171,
				"MediaTrackNext",
				124,
				"MediaTrackNext",
				176,
				"VK_MEDIA_NEXT_TRACK",
				"",
				""
			],
			[
				1,
				172,
				"MediaTrackPrevious",
				125,
				"MediaTrackPrevious",
				177,
				"VK_MEDIA_PREV_TRACK",
				"",
				""
			],
			[
				1,
				173,
				"MediaStop",
				126,
				"MediaStop",
				178,
				"VK_MEDIA_STOP",
				"",
				""
			],
			[
				1,
				174,
				"Eject",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				175,
				"MediaPlayPause",
				127,
				"MediaPlayPause",
				179,
				"VK_MEDIA_PLAY_PAUSE",
				"",
				""
			],
			[
				1,
				176,
				"MediaSelect",
				128,
				"LaunchMediaPlayer",
				181,
				"VK_MEDIA_LAUNCH_MEDIA_SELECT",
				"",
				""
			],
			[
				1,
				177,
				"LaunchMail",
				129,
				"LaunchMail",
				180,
				"VK_MEDIA_LAUNCH_MAIL",
				"",
				""
			],
			[
				1,
				178,
				"LaunchApp2",
				130,
				"LaunchApp2",
				183,
				"VK_MEDIA_LAUNCH_APP2",
				"",
				""
			],
			[
				1,
				179,
				"LaunchApp1",
				0,
				"",
				0,
				"VK_MEDIA_LAUNCH_APP1",
				"",
				""
			],
			[
				1,
				180,
				"SelectTask",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				181,
				"LaunchScreenSaver",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				182,
				"BrowserSearch",
				120,
				"BrowserSearch",
				170,
				"VK_BROWSER_SEARCH",
				"",
				""
			],
			[
				1,
				183,
				"BrowserHome",
				121,
				"BrowserHome",
				172,
				"VK_BROWSER_HOME",
				"",
				""
			],
			[
				1,
				184,
				"BrowserBack",
				122,
				"BrowserBack",
				166,
				"VK_BROWSER_BACK",
				"",
				""
			],
			[
				1,
				185,
				"BrowserForward",
				123,
				"BrowserForward",
				167,
				"VK_BROWSER_FORWARD",
				"",
				""
			],
			[
				1,
				186,
				"BrowserStop",
				0,
				"",
				0,
				"VK_BROWSER_STOP",
				"",
				""
			],
			[
				1,
				187,
				"BrowserRefresh",
				0,
				"",
				0,
				"VK_BROWSER_REFRESH",
				"",
				""
			],
			[
				1,
				188,
				"BrowserFavorites",
				0,
				"",
				0,
				"VK_BROWSER_FAVORITES",
				"",
				""
			],
			[
				1,
				189,
				"ZoomToggle",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				190,
				"MailReply",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				191,
				"MailForward",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				192,
				"MailSend",
				0,
				"",
				0,
				"",
				"",
				""
			],
			[
				1,
				0,
				"",
				114,
				"KeyInComposition",
				229,
				"",
				"",
				""
			],
			[
				1,
				0,
				"",
				116,
				"ABNT_C2",
				194,
				"VK_ABNT_C2",
				"",
				""
			],
			[
				1,
				0,
				"",
				96,
				"OEM_8",
				223,
				"VK_OEM_8",
				"",
				""
			],
			[
				1,
				0,
				"",
				0,
				"",
				0,
				"VK_KANA",
				"",
				""
			],
			[
				1,
				0,
				"",
				0,
				"",
				0,
				"VK_HANGUL",
				"",
				""
			],
			[
				1,
				0,
				"",
				0,
				"",
				0,
				"VK_JUNJA",
				"",
				""
			],
			[
				1,
				0,
				"",
				0,
				"",
				0,
				"VK_FINAL",
				"",
				""
			],
			[
				1,
				0,
				"",
				0,
				"",
				0,
				"VK_HANJA",
				"",
				""
			],
			[
				1,
				0,
				"",
				0,
				"",
				0,
				"VK_KANJI",
				"",
				""
			],
			[
				1,
				0,
				"",
				0,
				"",
				0,
				"VK_CONVERT",
				"",
				""
			],
			[
				1,
				0,
				"",
				0,
				"",
				0,
				"VK_NONCONVERT",
				"",
				""
			],
			[
				1,
				0,
				"",
				0,
				"",
				0,
				"VK_ACCEPT",
				"",
				""
			],
			[
				1,
				0,
				"",
				0,
				"",
				0,
				"VK_MODECHANGE",
				"",
				""
			],
			[
				1,
				0,
				"",
				0,
				"",
				0,
				"VK_SELECT",
				"",
				""
			],
			[
				1,
				0,
				"",
				0,
				"",
				0,
				"VK_PRINT",
				"",
				""
			],
			[
				1,
				0,
				"",
				0,
				"",
				0,
				"VK_EXECUTE",
				"",
				""
			],
			[
				1,
				0,
				"",
				0,
				"",
				0,
				"VK_SNAPSHOT",
				"",
				""
			],
			[
				1,
				0,
				"",
				0,
				"",
				0,
				"VK_HELP",
				"",
				""
			],
			[
				1,
				0,
				"",
				0,
				"",
				0,
				"VK_APPS",
				"",
				""
			],
			[
				1,
				0,
				"",
				0,
				"",
				0,
				"VK_PROCESSKEY",
				"",
				""
			],
			[
				1,
				0,
				"",
				0,
				"",
				0,
				"VK_PACKET",
				"",
				""
			],
			[
				1,
				0,
				"",
				0,
				"",
				0,
				"VK_DBE_SBCSCHAR",
				"",
				""
			],
			[
				1,
				0,
				"",
				0,
				"",
				0,
				"VK_DBE_DBCSCHAR",
				"",
				""
			],
			[
				1,
				0,
				"",
				0,
				"",
				0,
				"VK_ATTN",
				"",
				""
			],
			[
				1,
				0,
				"",
				0,
				"",
				0,
				"VK_CRSEL",
				"",
				""
			],
			[
				1,
				0,
				"",
				0,
				"",
				0,
				"VK_EXSEL",
				"",
				""
			],
			[
				1,
				0,
				"",
				0,
				"",
				0,
				"VK_EREOF",
				"",
				""
			],
			[
				1,
				0,
				"",
				0,
				"",
				0,
				"VK_PLAY",
				"",
				""
			],
			[
				1,
				0,
				"",
				0,
				"",
				0,
				"VK_ZOOM",
				"",
				""
			],
			[
				1,
				0,
				"",
				0,
				"",
				0,
				"VK_NONAME",
				"",
				""
			],
			[
				1,
				0,
				"",
				0,
				"",
				0,
				"VK_PA1",
				"",
				""
			],
			[
				1,
				0,
				"",
				0,
				"",
				0,
				"VK_OEM_CLEAR",
				"",
				""
			]
		], n = [], r = [];
		for (const s of t) {
			const [i, o, l, u, c, h, m, g, f] = s;
			if (r[o] || (r[o] = !0, Vo[l] = o, $o[l.toLowerCase()] = o, i && (xs[o] = u)), !n[u]) {
				if (n[u] = !0, !c) throw new Error(`String representation missing for key code ${u} around scan code ${l}`);
				an.define(u, c), Qn.define(u, g || c), Yn.define(u, f || g || c);
			}
			h && (Bo[h] = u);
		}
	})();
	var Es;
	(function(e) {
		function t(l) {
			return an.keyCodeToStr(l);
		}
		e.toString = t;
		function n(l) {
			return an.strToKeyCode(l);
		}
		e.fromString = n;
		function r(l) {
			return Qn.keyCodeToStr(l);
		}
		e.toUserSettingsUS = r;
		function s(l) {
			return Yn.keyCodeToStr(l);
		}
		e.toUserSettingsGeneral = s;
		function i(l) {
			return Qn.strToKeyCode(l) || Yn.strToKeyCode(l);
		}
		e.fromUserSettings = i;
		function o(l) {
			if (l >= 98 && l <= 113) return null;
			switch (l) {
				case 16: return "Up";
				case 18: return "Down";
				case 15: return "Left";
				case 17: return "Right";
				case 20: return "Delete";
			}
			return an.keyCodeToStr(l);
		}
		e.toElectronAccelerator = o;
	})(Es || (Es = {}));
	function Wo(e, t) {
		return (e | (t & 65535) << 16 >>> 0) >>> 0;
	}
	const Uo = 65, Ho = 97, zo = 90, Oo = 122, Ue = 46, ee = 47, ce = 92, Ee = 58, jo = 63;
	var Cs = class extends Error {
		constructor(e, t, n) {
			let r;
			typeof t == "string" && t.indexOf("not ") === 0 ? (r = "must not be", t = t.replace(/^not /, "")) : r = "must be";
			let s = `The "${e}" ${e.indexOf(".") !== -1 ? "property" : "argument"} ${r} of type ${t}`;
			s += `. Received type ${typeof n}`, super(s), this.code = "ERR_INVALID_ARG_TYPE";
		}
	};
	function Go(e, t) {
		if (e === null || typeof e != "object") throw new Cs(t, "Object", e);
	}
	function Q(e, t) {
		if (typeof e != "string") throw new Cs(t, "string", e);
	}
	const Ce = Qa === "win32";
	function W(e) {
		return e === ee || e === ce;
	}
	function Jn(e) {
		return e === ee;
	}
	function Ae(e) {
		return e >= Uo && e <= zo || e >= Ho && e <= Oo;
	}
	function on(e, t, n, r) {
		let s = "", i = 0, o = -1, l = 0, u = 0;
		for (let c = 0; c <= e.length; ++c) {
			if (c < e.length) u = e.charCodeAt(c);
			else {
				if (r(u)) break;
				u = ee;
			}
			if (r(u)) {
				if (!(o === c - 1 || l === 1)) if (l === 2) {
					if (s.length < 2 || i !== 2 || s.charCodeAt(s.length - 1) !== Ue || s.charCodeAt(s.length - 2) !== Ue) {
						if (s.length > 2) {
							const h = s.lastIndexOf(n);
							h === -1 ? (s = "", i = 0) : (s = s.slice(0, h), i = s.length - 1 - s.lastIndexOf(n)), o = c, l = 0;
							continue;
						} else if (s.length !== 0) {
							s = "", i = 0, o = c, l = 0;
							continue;
						}
					}
					t && (s += s.length > 0 ? `${n}..` : "..", i = 2);
				} else s.length > 0 ? s += `${n}${e.slice(o + 1, c)}` : s = e.slice(o + 1, c), i = c - o - 1;
				o = c, l = 0;
			} else u === Ue && l !== -1 ? ++l : l = -1;
		}
		return s;
	}
	function Xo(e) {
		return e ? `${e[0] === "." ? "" : "."}${e}` : "";
	}
	function As(e, t) {
		Go(t, "pathObject");
		const n = t.dir || t.root, r = t.base || `${t.name || ""}${Xo(t.ext)}`;
		return n ? n === t.root ? `${n}${r}` : `${n}${e}${r}` : r;
	}
	const ae = {
		resolve(...e) {
			let t = "", n = "", r = !1;
			for (let s = e.length - 1; s >= -1; s--) {
				let i;
				if (s >= 0) {
					if (i = e[s], Q(i, `paths[${s}]`), i.length === 0) continue;
				} else t.length === 0 ? i = tn() : (i = Kr[`=${t}`] || tn(), (i === void 0 || i.slice(0, 2).toLowerCase() !== t.toLowerCase() && i.charCodeAt(2) === ce) && (i = `${t}\\`));
				const o = i.length;
				let l = 0, u = "", c = !1;
				const h = i.charCodeAt(0);
				if (o === 1) W(h) && (l = 1, c = !0);
				else if (W(h)) if (c = !0, W(i.charCodeAt(1))) {
					let m = 2, g = m;
					for (; m < o && !W(i.charCodeAt(m));) m++;
					if (m < o && m !== g) {
						const f = i.slice(g, m);
						for (g = m; m < o && W(i.charCodeAt(m));) m++;
						if (m < o && m !== g) {
							for (g = m; m < o && !W(i.charCodeAt(m));) m++;
							(m === o || m !== g) && (u = `\\\\${f}\\${i.slice(g, m)}`, l = m);
						}
					}
				} else l = 1;
				else Ae(h) && i.charCodeAt(1) === Ee && (u = i.slice(0, 2), l = 2, o > 2 && W(i.charCodeAt(2)) && (c = !0, l = 3));
				if (u.length > 0) if (t.length > 0) {
					if (u.toLowerCase() !== t.toLowerCase()) continue;
				} else t = u;
				if (r) {
					if (t.length > 0) break;
				} else if (n = `${i.slice(l)}\\${n}`, r = c, c && t.length > 0) break;
			}
			return n = on(n, !r, "\\", W), r ? `${t}\\${n}` : `${t}${n}` || ".";
		},
		normalize(e) {
			Q(e, "path");
			const t = e.length;
			if (t === 0) return ".";
			let n = 0, r, s = !1;
			const i = e.charCodeAt(0);
			if (t === 1) return Jn(i) ? "\\" : e;
			if (W(i)) if (s = !0, W(e.charCodeAt(1))) {
				let l = 2, u = l;
				for (; l < t && !W(e.charCodeAt(l));) l++;
				if (l < t && l !== u) {
					const c = e.slice(u, l);
					for (u = l; l < t && W(e.charCodeAt(l));) l++;
					if (l < t && l !== u) {
						for (u = l; l < t && !W(e.charCodeAt(l));) l++;
						if (l === t) return `\\\\${c}\\${e.slice(u)}\\`;
						l !== u && (r = `\\\\${c}\\${e.slice(u, l)}`, n = l);
					}
				}
			} else n = 1;
			else Ae(i) && e.charCodeAt(1) === Ee && (r = e.slice(0, 2), n = 2, t > 2 && W(e.charCodeAt(2)) && (s = !0, n = 3));
			let o = n < t ? on(e.slice(n), !s, "\\", W) : "";
			if (o.length === 0 && !s && (o = "."), o.length > 0 && W(e.charCodeAt(t - 1)) && (o += "\\"), !s && r === void 0 && e.includes(":")) {
				if (o.length >= 2 && Ae(o.charCodeAt(0)) && o.charCodeAt(1) === Ee) return `.\\${o}`;
				let l = e.indexOf(":");
				do
					if (l === t - 1 || W(e.charCodeAt(l + 1))) return `.\\${o}`;
				while ((l = e.indexOf(":", l + 1)) !== -1);
			}
			return r === void 0 ? s ? `\\${o}` : o : s ? `${r}\\${o}` : `${r}${o}`;
		},
		isAbsolute(e) {
			Q(e, "path");
			const t = e.length;
			if (t === 0) return !1;
			const n = e.charCodeAt(0);
			return W(n) || t > 2 && Ae(n) && e.charCodeAt(1) === Ee && W(e.charCodeAt(2));
		},
		join(...e) {
			if (e.length === 0) return ".";
			let t, n;
			for (let i = 0; i < e.length; ++i) {
				const o = e[i];
				Q(o, "path"), o.length > 0 && (t === void 0 ? t = n = o : t += `\\${o}`);
			}
			if (t === void 0) return ".";
			let r = !0, s = 0;
			if (typeof n == "string" && W(n.charCodeAt(0))) {
				++s;
				const i = n.length;
				i > 1 && W(n.charCodeAt(1)) && (++s, i > 2 && (W(n.charCodeAt(2)) ? ++s : r = !1));
			}
			if (r) {
				for (; s < t.length && W(t.charCodeAt(s));) s++;
				s >= 2 && (t = `\\${t.slice(s)}`);
			}
			return ae.normalize(t);
		},
		relative(e, t) {
			if (Q(e, "from"), Q(t, "to"), e === t) return "";
			const n = ae.resolve(e), r = ae.resolve(t);
			if (n === r || (e = n.toLowerCase(), t = r.toLowerCase(), e === t)) return "";
			if (n.length !== e.length || r.length !== t.length) {
				const d = n.split("\\"), p = r.split("\\");
				d[d.length - 1] === "" && d.pop(), p[p.length - 1] === "" && p.pop();
				const y = d.length, v = p.length, L = y < v ? y : v;
				let b;
				for (b = 0; b < L && d[b].toLowerCase() === p[b].toLowerCase(); b++);
				return b === 0 ? r : b === L ? v > L ? p.slice(b).join("\\") : y > L ? "..\\".repeat(y - 1 - b) + ".." : "" : "..\\".repeat(y - b) + p.slice(b).join("\\");
			}
			let s = 0;
			for (; s < e.length && e.charCodeAt(s) === ce;) s++;
			let i = e.length;
			for (; i - 1 > s && e.charCodeAt(i - 1) === ce;) i--;
			const o = i - s;
			let l = 0;
			for (; l < t.length && t.charCodeAt(l) === ce;) l++;
			let u = t.length;
			for (; u - 1 > l && t.charCodeAt(u - 1) === ce;) u--;
			const c = u - l, h = o < c ? o : c;
			let m = -1, g = 0;
			for (; g < h; g++) {
				const d = e.charCodeAt(s + g);
				if (d !== t.charCodeAt(l + g)) break;
				d === ce && (m = g);
			}
			if (g !== h) {
				if (m === -1) return r;
			} else {
				if (c > h) {
					if (t.charCodeAt(l + g) === ce) return r.slice(l + g + 1);
					if (g === 2) return r.slice(l + g);
				}
				o > h && (e.charCodeAt(s + g) === ce ? m = g : g === 2 && (m = 3)), m === -1 && (m = 0);
			}
			let f = "";
			for (g = s + m + 1; g <= i; ++g) (g === i || e.charCodeAt(g) === ce) && (f += f.length === 0 ? ".." : "\\..");
			return l += m, f.length > 0 ? `${f}${r.slice(l, u)}` : (r.charCodeAt(l) === ce && ++l, r.slice(l, u));
		},
		toNamespacedPath(e) {
			if (typeof e != "string" || e.length === 0) return e;
			const t = ae.resolve(e);
			if (t.length <= 2) return e;
			if (t.charCodeAt(0) === ce) {
				if (t.charCodeAt(1) === ce) {
					const n = t.charCodeAt(2);
					if (n !== jo && n !== Ue) return `\\\\?\\UNC\\${t.slice(2)}`;
				}
			} else if (Ae(t.charCodeAt(0)) && t.charCodeAt(1) === Ee && t.charCodeAt(2) === ce) return `\\\\?\\${t}`;
			return t;
		},
		dirname(e) {
			Q(e, "path");
			const t = e.length;
			if (t === 0) return ".";
			let n = -1, r = 0;
			const s = e.charCodeAt(0);
			if (t === 1) return W(s) ? e : ".";
			if (W(s)) {
				if (n = r = 1, W(e.charCodeAt(1))) {
					let l = 2, u = l;
					for (; l < t && !W(e.charCodeAt(l));) l++;
					if (l < t && l !== u) {
						for (u = l; l < t && W(e.charCodeAt(l));) l++;
						if (l < t && l !== u) {
							for (u = l; l < t && !W(e.charCodeAt(l));) l++;
							if (l === t) return e;
							l !== u && (n = r = l + 1);
						}
					}
				}
			} else Ae(s) && e.charCodeAt(1) === Ee && (n = t > 2 && W(e.charCodeAt(2)) ? 3 : 2, r = n);
			let i = -1, o = !0;
			for (let l = t - 1; l >= r; --l) if (W(e.charCodeAt(l))) {
				if (!o) {
					i = l;
					break;
				}
			} else o = !1;
			if (i === -1) {
				if (n === -1) return ".";
				i = n;
			}
			return e.slice(0, i);
		},
		basename(e, t) {
			t !== void 0 && Q(t, "suffix"), Q(e, "path");
			let n = 0, r = -1, s = !0, i;
			if (e.length >= 2 && Ae(e.charCodeAt(0)) && e.charCodeAt(1) === Ee && (n = 2), t !== void 0 && t.length > 0 && t.length <= e.length) {
				if (t === e) return "";
				let o = t.length - 1, l = -1;
				for (i = e.length - 1; i >= n; --i) {
					const u = e.charCodeAt(i);
					if (W(u)) {
						if (!s) {
							n = i + 1;
							break;
						}
					} else l === -1 && (s = !1, l = i + 1), o >= 0 && (u === t.charCodeAt(o) ? --o === -1 && (r = i) : (o = -1, r = l));
				}
				return n === r ? r = l : r === -1 && (r = e.length), e.slice(n, r);
			}
			for (i = e.length - 1; i >= n; --i) if (W(e.charCodeAt(i))) {
				if (!s) {
					n = i + 1;
					break;
				}
			} else r === -1 && (s = !1, r = i + 1);
			return r === -1 ? "" : e.slice(n, r);
		},
		extname(e) {
			Q(e, "path");
			let t = 0, n = -1, r = 0, s = -1, i = !0, o = 0;
			e.length >= 2 && e.charCodeAt(1) === Ee && Ae(e.charCodeAt(0)) && (t = r = 2);
			for (let l = e.length - 1; l >= t; --l) {
				const u = e.charCodeAt(l);
				if (W(u)) {
					if (!i) {
						r = l + 1;
						break;
					}
					continue;
				}
				s === -1 && (i = !1, s = l + 1), u === Ue ? n === -1 ? n = l : o !== 1 && (o = 1) : n !== -1 && (o = -1);
			}
			return n === -1 || s === -1 || o === 0 || o === 1 && n === s - 1 && n === r + 1 ? "" : e.slice(n, s);
		},
		format: As.bind(null, "\\"),
		parse(e) {
			Q(e, "path");
			const t = {
				root: "",
				dir: "",
				base: "",
				ext: "",
				name: ""
			};
			if (e.length === 0) return t;
			const n = e.length;
			let r = 0, s = e.charCodeAt(0);
			if (n === 1) return W(s) ? (t.root = t.dir = e, t) : (t.base = t.name = e, t);
			if (W(s)) {
				if (r = 1, W(e.charCodeAt(1))) {
					let m = 2, g = m;
					for (; m < n && !W(e.charCodeAt(m));) m++;
					if (m < n && m !== g) {
						for (g = m; m < n && W(e.charCodeAt(m));) m++;
						if (m < n && m !== g) {
							for (g = m; m < n && !W(e.charCodeAt(m));) m++;
							m === n ? r = m : m !== g && (r = m + 1);
						}
					}
				}
			} else if (Ae(s) && e.charCodeAt(1) === Ee) {
				if (n <= 2) return t.root = t.dir = e, t;
				if (r = 2, W(e.charCodeAt(2))) {
					if (n === 3) return t.root = t.dir = e, t;
					r = 3;
				}
			}
			r > 0 && (t.root = e.slice(0, r));
			let i = -1, o = r, l = -1, u = !0, c = e.length - 1, h = 0;
			for (; c >= r; --c) {
				if (s = e.charCodeAt(c), W(s)) {
					if (!u) {
						o = c + 1;
						break;
					}
					continue;
				}
				l === -1 && (u = !1, l = c + 1), s === Ue ? i === -1 ? i = c : h !== 1 && (h = 1) : i !== -1 && (h = -1);
			}
			return l !== -1 && (i === -1 || h === 0 || h === 1 && i === l - 1 && i === o + 1 ? t.base = t.name = e.slice(o, l) : (t.name = e.slice(o, i), t.base = e.slice(o, l), t.ext = e.slice(i, l))), o > 0 && o !== r ? t.dir = e.slice(0, o - 1) : t.dir = t.root, t;
		},
		sep: "\\",
		delimiter: ";",
		win32: null,
		posix: null
	}, Qo = (() => {
		if (Ce) {
			const e = /\\/g;
			return () => {
				const t = tn().replace(e, "/");
				return t.slice(t.indexOf("/"));
			};
		}
		return () => tn();
	})(), le = {
		resolve(...e) {
			let t = "", n = !1;
			for (let r = e.length - 1; r >= 0 && !n; r--) {
				const s = e[r];
				Q(s, `paths[${r}]`), s.length !== 0 && (t = `${s}/${t}`, n = s.charCodeAt(0) === ee);
			}
			if (!n) {
				const r = Qo();
				t = `${r}/${t}`, n = r.charCodeAt(0) === ee;
			}
			return t = on(t, !n, "/", Jn), n ? `/${t}` : t.length > 0 ? t : ".";
		},
		normalize(e) {
			if (Q(e, "path"), e.length === 0) return ".";
			const t = e.charCodeAt(0) === ee, n = e.charCodeAt(e.length - 1) === ee;
			return e = on(e, !t, "/", Jn), e.length === 0 ? t ? "/" : n ? "./" : "." : (n && (e += "/"), t ? `/${e}` : e);
		},
		isAbsolute(e) {
			return Q(e, "path"), e.length > 0 && e.charCodeAt(0) === ee;
		},
		join(...e) {
			if (e.length === 0) return ".";
			const t = [];
			for (let n = 0; n < e.length; ++n) {
				const r = e[n];
				Q(r, "path"), r.length > 0 && t.push(r);
			}
			return t.length === 0 ? "." : le.normalize(t.join("/"));
		},
		relative(e, t) {
			if (Q(e, "from"), Q(t, "to"), e === t || (e = le.resolve(e), t = le.resolve(t), e === t)) return "";
			const n = 1, r = e.length, s = r - n, i = 1, o = t.length - i, l = s < o ? s : o;
			let u = -1, c = 0;
			for (; c < l; c++) {
				const m = e.charCodeAt(n + c);
				if (m !== t.charCodeAt(i + c)) break;
				m === ee && (u = c);
			}
			if (c === l) if (o > l) {
				if (t.charCodeAt(i + c) === ee) return t.slice(i + c + 1);
				if (c === 0) return t.slice(i + c);
			} else s > l && (e.charCodeAt(n + c) === ee ? u = c : c === 0 && (u = 0));
			let h = "";
			for (c = n + u + 1; c <= r; ++c) (c === r || e.charCodeAt(c) === ee) && (h += h.length === 0 ? ".." : "/..");
			return `${h}${t.slice(i + u)}`;
		},
		toNamespacedPath(e) {
			return e;
		},
		dirname(e) {
			if (Q(e, "path"), e.length === 0) return ".";
			const t = e.charCodeAt(0) === ee;
			let n = -1, r = !0;
			for (let s = e.length - 1; s >= 1; --s) if (e.charCodeAt(s) === ee) {
				if (!r) {
					n = s;
					break;
				}
			} else r = !1;
			return n === -1 ? t ? "/" : "." : t && n === 1 ? "//" : e.slice(0, n);
		},
		basename(e, t) {
			t !== void 0 && Q(t, "suffix"), Q(e, "path");
			let n = 0, r = -1, s = !0, i;
			if (t !== void 0 && t.length > 0 && t.length <= e.length) {
				if (t === e) return "";
				let o = t.length - 1, l = -1;
				for (i = e.length - 1; i >= 0; --i) {
					const u = e.charCodeAt(i);
					if (u === ee) {
						if (!s) {
							n = i + 1;
							break;
						}
					} else l === -1 && (s = !1, l = i + 1), o >= 0 && (u === t.charCodeAt(o) ? --o === -1 && (r = i) : (o = -1, r = l));
				}
				return n === r ? r = l : r === -1 && (r = e.length), e.slice(n, r);
			}
			for (i = e.length - 1; i >= 0; --i) if (e.charCodeAt(i) === ee) {
				if (!s) {
					n = i + 1;
					break;
				}
			} else r === -1 && (s = !1, r = i + 1);
			return r === -1 ? "" : e.slice(n, r);
		},
		extname(e) {
			Q(e, "path");
			let t = -1, n = 0, r = -1, s = !0, i = 0;
			for (let o = e.length - 1; o >= 0; --o) {
				const l = e[o];
				if (l === "/") {
					if (!s) {
						n = o + 1;
						break;
					}
					continue;
				}
				r === -1 && (s = !1, r = o + 1), l === "." ? t === -1 ? t = o : i !== 1 && (i = 1) : t !== -1 && (i = -1);
			}
			return t === -1 || r === -1 || i === 0 || i === 1 && t === r - 1 && t === n + 1 ? "" : e.slice(t, r);
		},
		format: As.bind(null, "/"),
		parse(e) {
			Q(e, "path");
			const t = {
				root: "",
				dir: "",
				base: "",
				ext: "",
				name: ""
			};
			if (e.length === 0) return t;
			const n = e.charCodeAt(0) === ee;
			let r;
			n ? (t.root = "/", r = 1) : r = 0;
			let s = -1, i = 0, o = -1, l = !0, u = e.length - 1, c = 0;
			for (; u >= r; --u) {
				const h = e.charCodeAt(u);
				if (h === ee) {
					if (!l) {
						i = u + 1;
						break;
					}
					continue;
				}
				o === -1 && (l = !1, o = u + 1), h === Ue ? s === -1 ? s = u : c !== 1 && (c = 1) : s !== -1 && (c = -1);
			}
			if (o !== -1) {
				const h = i === 0 && n ? 1 : i;
				s === -1 || c === 0 || c === 1 && s === o - 1 && s === i + 1 ? t.base = t.name = e.slice(h, o) : (t.name = e.slice(h, s), t.base = e.slice(h, o), t.ext = e.slice(s, o));
			}
			return i > 0 ? t.dir = e.slice(0, i - 1) : n && (t.dir = "/"), t;
		},
		sep: "/",
		delimiter: ":",
		win32: null,
		posix: null
	};
	le.win32 = ae.win32 = ae, le.posix = ae.posix = le;
	Ce ? ae.normalize : le.normalize;
	Ce ? ae.join : le.join;
	Ce ? ae.resolve : le.resolve;
	Ce ? ae.relative : le.relative;
	Ce ? ae.dirname : le.dirname;
	Ce ? ae.basename : le.basename;
	Ce ? ae.extname : le.extname;
	Ce ? ae.sep : le.sep;
	const Yo = /^\w[\w\d+.-]*$/, Jo = /^\//, Zo = /^\/\//;
	function Ko(e, t) {
		if (!e.scheme && t) throw new Error(`[UriError]: Scheme is missing: {scheme: "", authority: "${e.authority}", path: "${e.path}", query: "${e.query}", fragment: "${e.fragment}"}`);
		if (e.scheme && !Yo.test(e.scheme)) {
			const n = [...e.scheme.matchAll(/[^\w\d+.-]/gu)], r = n.length > 0 ? ` Found '${n[0][0]}' at index ${n[0].index} (${n.length} total)` : "";
			throw new Error(`[UriError]: Scheme contains illegal characters.${r} (len:${e.scheme.length})`);
		}
		if (e.path) {
			if (e.authority) {
				if (!Jo.test(e.path)) throw new Error("[UriError]: If a URI contains an authority component, then the path component must either be empty or begin with a slash (\"/\") character");
			} else if (Zo.test(e.path)) throw new Error("[UriError]: If a URI does not contain an authority component, then the path cannot begin with two slash characters (\"//\")");
		}
	}
	function el(e, t) {
		return !e && !t ? "file" : e;
	}
	function tl(e, t) {
		switch (e) {
			case "https":
			case "http":
			case "file":
				t ? t[0] !== ye && (t = ye + t) : t = ye;
				break;
		}
		return t;
	}
	const j = "", ye = "/", nl = /^(([^:/?#]+?):)?(\/\/([^/?#]*))?([^?#]*)(\?([^#]*))?(#(.*))?/;
	var Zn = class Ln {
		static isUri(t) {
			return t instanceof Ln ? !0 : !t || typeof t != "object" ? !1 : typeof t.authority == "string" && typeof t.fragment == "string" && typeof t.path == "string" && typeof t.query == "string" && typeof t.scheme == "string" && typeof t.fsPath == "string" && typeof t.with == "function" && typeof t.toString == "function";
		}
		constructor(t, n, r, s, i, o = !1) {
			typeof t == "object" ? (this.scheme = t.scheme || j, this.authority = t.authority || j, this.path = t.path || j, this.query = t.query || j, this.fragment = t.fragment || j) : (this.scheme = el(t, o), this.authority = n || j, this.path = tl(this.scheme, r || j), this.query = s || j, this.fragment = i || j, Ko(this, o));
		}
		get fsPath() {
			return Kn(this, !1);
		}
		with(t) {
			if (!t) return this;
			let { scheme: n, authority: r, path: s, query: i, fragment: o } = t;
			return n === void 0 ? n = this.scheme : n === null && (n = j), r === void 0 ? r = this.authority : r === null && (r = j), s === void 0 ? s = this.path : s === null && (s = j), i === void 0 ? i = this.query : i === null && (i = j), o === void 0 ? o = this.fragment : o === null && (o = j), n === this.scheme && r === this.authority && s === this.path && i === this.query && o === this.fragment ? this : new it(n, r, s, i, o);
		}
		static parse(t, n = !1) {
			const r = nl.exec(t);
			return r ? new it(r[2] || j, ln(r[4] || j), ln(r[5] || j), ln(r[7] || j), ln(r[9] || j), n) : new it(j, j, j, j, j);
		}
		static file(t) {
			let n = j;
			if (xt && (t = t.replace(/\\/g, ye)), t[0] === ye && t[1] === ye) {
				const r = t.indexOf(ye, 2);
				r === -1 ? (n = t.substring(2), t = ye) : (n = t.substring(2, r), t = t.substring(r) || ye);
			}
			return new it("file", n, t, j, j);
		}
		static from(t, n) {
			return new it(t.scheme, t.authority, t.path, t.query, t.fragment, n);
		}
		static joinPath(t, ...n) {
			if (!t.path) throw new Error(`[UriError]: cannot call joinPath on URI without path: ${t.toString()}`);
			let r;
			return xt && t.scheme === "file" ? r = Ln.file(ae.join(Kn(t, !0), ...n)).path : r = le.join(t.path, ...n), t.with({ path: r });
		}
		toString(t = !1) {
			return er(this, t);
		}
		toJSON() {
			return this;
		}
		static revive(t) {
			if (t) {
				if (t instanceof Ln) return t;
				{
					const n = new it(t);
					return n._formatted = t.external ?? null, n._fsPath = t._sep === Ms ? t.fsPath ?? null : null, n;
				}
			} else return t;
		}
	};
	const Ms = xt ? 1 : void 0;
	var it = class extends Zn {
		constructor() {
			super(...arguments), this._formatted = null, this._fsPath = null;
		}
		get fsPath() {
			return this._fsPath || (this._fsPath = Kn(this, !1)), this._fsPath;
		}
		toString(e = !1) {
			return e ? er(this, !0) : (this._formatted || (this._formatted = er(this, !1)), this._formatted);
		}
		toJSON() {
			const e = { $mid: 1 };
			return this._fsPath && (e.fsPath = this._fsPath, e._sep = Ms), this._formatted && (e.external = this._formatted), this.path && (e.path = this.path), this.scheme && (e.scheme = this.scheme), this.authority && (e.authority = this.authority), this.query && (e.query = this.query), this.fragment && (e.fragment = this.fragment), e;
		}
	};
	const ks = {
		58: "%3A",
		47: "%2F",
		63: "%3F",
		35: "%23",
		91: "%5B",
		93: "%5D",
		64: "%40",
		33: "%21",
		36: "%24",
		38: "%26",
		39: "%27",
		40: "%28",
		41: "%29",
		42: "%2A",
		43: "%2B",
		44: "%2C",
		59: "%3B",
		61: "%3D",
		32: "%20"
	};
	function Ts(e, t, n) {
		let r, s = -1;
		for (let i = 0; i < e.length; i++) {
			const o = e.charCodeAt(i);
			if (o >= 97 && o <= 122 || o >= 65 && o <= 90 || o >= 48 && o <= 57 || o === 45 || o === 46 || o === 95 || o === 126 || t && o === 47 || n && o === 91 || n && o === 93 || n && o === 58) s !== -1 && (r += encodeURIComponent(e.substring(s, i)), s = -1), r !== void 0 && (r += e.charAt(i));
			else {
				r === void 0 && (r = e.substr(0, i));
				const l = ks[o];
				l !== void 0 ? (s !== -1 && (r += encodeURIComponent(e.substring(s, i)), s = -1), r += l) : s === -1 && (s = i);
			}
		}
		return s !== -1 && (r += encodeURIComponent(e.substring(s))), r !== void 0 ? r : e;
	}
	function rl(e) {
		let t = e.indexOf("?");
		const n = e.indexOf("#");
		if ((t === -1 || n !== -1 && n < t) && (t = n), t === -1) return e;
		let r = e.substring(0, t), s = t;
		for (; t < e.length; t++) {
			const i = e.charCodeAt(t);
			(i === 35 || i === 63) && (s < t && (r += e.substring(s, t)), r += ks[i], s = t + 1);
		}
		return s < e.length && (r += e.substring(s)), r;
	}
	function Kn(e, t) {
		let n;
		return e.authority && e.path.length > 1 && e.scheme === "file" ? n = `//${e.authority}${e.path}` : e.path.charCodeAt(0) === 47 && (e.path.charCodeAt(1) >= 65 && e.path.charCodeAt(1) <= 90 || e.path.charCodeAt(1) >= 97 && e.path.charCodeAt(1) <= 122) && e.path.charCodeAt(2) === 58 ? t ? n = e.path.substr(1) : n = e.path[1].toLowerCase() + e.path.substr(2) : n = e.path, xt && (n = n.replace(/\//g, "\\")), n;
	}
	function er(e, t) {
		const n = t ? rl : Ts;
		let r = "", { scheme: s, authority: i, path: o, query: l, fragment: u } = e;
		if (s && (r += s, r += ":"), (i || s === "file") && (r += ye, r += ye), i) {
			let c = i.indexOf("@");
			if (c !== -1) {
				const h = i.substr(0, c);
				i = i.substr(c + 1), c = h.indexOf(":"), c === -1 ? r += n(h, !1, !1) : (r += n(h.substr(0, c), !1, !1), r += ":", r += n(h.substr(c + 1), !1, !1)), r += "@";
			}
			i = i.toLowerCase(), c = i.lastIndexOf(":"), c === -1 ? r += n(i, !1, !0) : (r += n(i.substr(0, c), !1, !0), r += i.substr(c));
		}
		if (o) {
			const c = s.toLowerCase();
			if (o.length >= 3 && o.charCodeAt(0) === 47 && o.charCodeAt(2) === 58) {
				const h = o.charCodeAt(1);
				h >= 65 && h <= 90 && c !== "http" && c !== "https" && (o = `/${String.fromCharCode(h + 32)}:${o.substr(3)}`);
			} else if (o.length >= 2 && o.charCodeAt(1) === 58) {
				const h = o.charCodeAt(0);
				h >= 65 && h <= 90 && c !== "http" && c !== "https" && (o = `${String.fromCharCode(h + 32)}:${o.substr(2)}`);
			}
			r += n(o, !0, !1);
		}
		return l && (r += "?", r += n(l, !1, !1)), u && (r += "#", r += t ? u : Ts(u, !1, !1)), r;
	}
	function Ps(e) {
		try {
			return decodeURIComponent(e);
		} catch {
			return e.length > 3 ? e.substr(0, 3) + Ps(e.substr(3)) : e;
		}
	}
	const Ds = /(%[0-9A-Za-z][0-9A-Za-z])+/g;
	function ln(e) {
		return e.match(Ds) ? e.replace(Ds, (t) => Ps(t)) : e;
	}
	var sl = class be extends B {
		constructor(t, n, r, s) {
			super(t, n, r, s), this.selectionStartLineNumber = t, this.selectionStartColumn = n, this.positionLineNumber = r, this.positionColumn = s;
		}
		toString() {
			return "[" + this.selectionStartLineNumber + "," + this.selectionStartColumn + " -> " + this.positionLineNumber + "," + this.positionColumn + "]";
		}
		equalsSelection(t) {
			return be.selectionsEqual(this, t);
		}
		static selectionsEqual(t, n) {
			return t.selectionStartLineNumber === n.selectionStartLineNumber && t.selectionStartColumn === n.selectionStartColumn && t.positionLineNumber === n.positionLineNumber && t.positionColumn === n.positionColumn;
		}
		getDirection() {
			return this.selectionStartLineNumber === this.startLineNumber && this.selectionStartColumn === this.startColumn ? 0 : 1;
		}
		setEndPosition(t, n) {
			return this.getDirection() === 0 ? new be(this.startLineNumber, this.startColumn, t, n) : new be(t, n, this.startLineNumber, this.startColumn);
		}
		getPosition() {
			return new z(this.positionLineNumber, this.positionColumn);
		}
		getSelectionStart() {
			return new z(this.selectionStartLineNumber, this.selectionStartColumn);
		}
		setStartPosition(t, n) {
			return this.getDirection() === 0 ? new be(t, n, this.endLineNumber, this.endColumn) : new be(this.endLineNumber, this.endColumn, t, n);
		}
		static fromPositions(t, n = t) {
			return new be(t.lineNumber, t.column, n.lineNumber, n.column);
		}
		static fromRange(t, n) {
			return n === 0 ? new be(t.startLineNumber, t.startColumn, t.endLineNumber, t.endColumn) : new be(t.endLineNumber, t.endColumn, t.startLineNumber, t.startColumn);
		}
		static liftSelection(t) {
			return new be(t.selectionStartLineNumber, t.selectionStartColumn, t.positionLineNumber, t.positionColumn);
		}
		static selectionsArrEqual(t, n) {
			if (t && !n || !t && n) return !1;
			if (!t && !n) return !0;
			if (t.length !== n.length) return !1;
			for (let r = 0, s = t.length; r < s; r++) if (!this.selectionsEqual(t[r], n[r])) return !1;
			return !0;
		}
		static isISelection(t) {
			return !!t && typeof t.selectionStartLineNumber == "number" && typeof t.selectionStartColumn == "number" && typeof t.positionLineNumber == "number" && typeof t.positionColumn == "number";
		}
		static createWithDirection(t, n, r, s, i) {
			return i === 0 ? new be(t, n, r, s) : new be(r, s, t, n);
		}
	};
	const Is = Object.create(null);
	function a(e, t) {
		if (Ta(t)) {
			const n = Is[t];
			if (n === void 0) throw new Error(`${e} references an unknown codicon: ${t}`);
			t = n;
		}
		return Is[e] = t, { id: e };
	}
	const il = {
		add: a("add", 6e4),
		plus: a("plus", 6e4),
		gistNew: a("gist-new", 6e4),
		repoCreate: a("repo-create", 6e4),
		lightbulb: a("lightbulb", 60001),
		lightBulb: a("light-bulb", 60001),
		repo: a("repo", 60002),
		repoDelete: a("repo-delete", 60002),
		gistFork: a("gist-fork", 60003),
		repoForked: a("repo-forked", 60003),
		gitPullRequest: a("git-pull-request", 60004),
		gitPullRequestAbandoned: a("git-pull-request-abandoned", 60004),
		recordKeys: a("record-keys", 60005),
		keyboard: a("keyboard", 60005),
		tag: a("tag", 60006),
		gitPullRequestLabel: a("git-pull-request-label", 60006),
		tagAdd: a("tag-add", 60006),
		tagRemove: a("tag-remove", 60006),
		person: a("person", 60007),
		personFollow: a("person-follow", 60007),
		personOutline: a("person-outline", 60007),
		personFilled: a("person-filled", 60007),
		sourceControl: a("source-control", 60008),
		mirror: a("mirror", 60009),
		mirrorPublic: a("mirror-public", 60009),
		star: a("star", 60010),
		starAdd: a("star-add", 60010),
		starDelete: a("star-delete", 60010),
		starEmpty: a("star-empty", 60010),
		comment: a("comment", 60011),
		commentAdd: a("comment-add", 60011),
		alert: a("alert", 60012),
		warning: a("warning", 60012),
		search: a("search", 60013),
		searchSave: a("search-save", 60013),
		logOut: a("log-out", 60014),
		signOut: a("sign-out", 60014),
		logIn: a("log-in", 60015),
		signIn: a("sign-in", 60015),
		eye: a("eye", 60016),
		eyeUnwatch: a("eye-unwatch", 60016),
		eyeWatch: a("eye-watch", 60016),
		circleFilled: a("circle-filled", 60017),
		primitiveDot: a("primitive-dot", 60017),
		closeDirty: a("close-dirty", 60017),
		debugBreakpoint: a("debug-breakpoint", 60017),
		debugBreakpointDisabled: a("debug-breakpoint-disabled", 60017),
		debugHint: a("debug-hint", 60017),
		terminalDecorationSuccess: a("terminal-decoration-success", 60017),
		primitiveSquare: a("primitive-square", 60018),
		edit: a("edit", 60019),
		pencil: a("pencil", 60019),
		info: a("info", 60020),
		issueOpened: a("issue-opened", 60020),
		gistPrivate: a("gist-private", 60021),
		gitForkPrivate: a("git-fork-private", 60021),
		lock: a("lock", 60021),
		mirrorPrivate: a("mirror-private", 60021),
		close: a("close", 60022),
		removeClose: a("remove-close", 60022),
		x: a("x", 60022),
		repoSync: a("repo-sync", 60023),
		sync: a("sync", 60023),
		clone: a("clone", 60024),
		desktopDownload: a("desktop-download", 60024),
		beaker: a("beaker", 60025),
		microscope: a("microscope", 60025),
		vm: a("vm", 60026),
		deviceDesktop: a("device-desktop", 60026),
		file: a("file", 60027),
		more: a("more", 60028),
		ellipsis: a("ellipsis", 60028),
		kebabHorizontal: a("kebab-horizontal", 60028),
		mailReply: a("mail-reply", 60029),
		reply: a("reply", 60029),
		organization: a("organization", 60030),
		organizationFilled: a("organization-filled", 60030),
		organizationOutline: a("organization-outline", 60030),
		newFile: a("new-file", 60031),
		fileAdd: a("file-add", 60031),
		newFolder: a("new-folder", 60032),
		fileDirectoryCreate: a("file-directory-create", 60032),
		trash: a("trash", 60033),
		trashcan: a("trashcan", 60033),
		history: a("history", 60034),
		clock: a("clock", 60034),
		folder: a("folder", 60035),
		fileDirectory: a("file-directory", 60035),
		symbolFolder: a("symbol-folder", 60035),
		logoGithub: a("logo-github", 60036),
		markGithub: a("mark-github", 60036),
		github: a("github", 60036),
		terminal: a("terminal", 60037),
		console: a("console", 60037),
		repl: a("repl", 60037),
		zap: a("zap", 60038),
		symbolEvent: a("symbol-event", 60038),
		error: a("error", 60039),
		stop: a("stop", 60039),
		variable: a("variable", 60040),
		symbolVariable: a("symbol-variable", 60040),
		array: a("array", 60042),
		symbolArray: a("symbol-array", 60042),
		symbolModule: a("symbol-module", 60043),
		symbolPackage: a("symbol-package", 60043),
		symbolNamespace: a("symbol-namespace", 60043),
		symbolObject: a("symbol-object", 60043),
		symbolMethod: a("symbol-method", 60044),
		symbolFunction: a("symbol-function", 60044),
		symbolConstructor: a("symbol-constructor", 60044),
		symbolBoolean: a("symbol-boolean", 60047),
		symbolNull: a("symbol-null", 60047),
		symbolNumeric: a("symbol-numeric", 60048),
		symbolNumber: a("symbol-number", 60048),
		symbolStructure: a("symbol-structure", 60049),
		symbolStruct: a("symbol-struct", 60049),
		symbolParameter: a("symbol-parameter", 60050),
		symbolTypeParameter: a("symbol-type-parameter", 60050),
		symbolKey: a("symbol-key", 60051),
		symbolText: a("symbol-text", 60051),
		symbolReference: a("symbol-reference", 60052),
		goToFile: a("go-to-file", 60052),
		symbolEnum: a("symbol-enum", 60053),
		symbolValue: a("symbol-value", 60053),
		symbolRuler: a("symbol-ruler", 60054),
		symbolUnit: a("symbol-unit", 60054),
		activateBreakpoints: a("activate-breakpoints", 60055),
		archive: a("archive", 60056),
		arrowBoth: a("arrow-both", 60057),
		arrowDown: a("arrow-down", 60058),
		arrowLeft: a("arrow-left", 60059),
		arrowRight: a("arrow-right", 60060),
		arrowSmallDown: a("arrow-small-down", 60061),
		arrowSmallLeft: a("arrow-small-left", 60062),
		arrowSmallRight: a("arrow-small-right", 60063),
		arrowSmallUp: a("arrow-small-up", 60064),
		arrowUp: a("arrow-up", 60065),
		bell: a("bell", 60066),
		bold: a("bold", 60067),
		book: a("book", 60068),
		bookmark: a("bookmark", 60069),
		debugBreakpointConditionalUnverified: a("debug-breakpoint-conditional-unverified", 60070),
		debugBreakpointConditional: a("debug-breakpoint-conditional", 60071),
		debugBreakpointConditionalDisabled: a("debug-breakpoint-conditional-disabled", 60071),
		debugBreakpointDataUnverified: a("debug-breakpoint-data-unverified", 60072),
		debugBreakpointData: a("debug-breakpoint-data", 60073),
		debugBreakpointDataDisabled: a("debug-breakpoint-data-disabled", 60073),
		debugBreakpointLogUnverified: a("debug-breakpoint-log-unverified", 60074),
		debugBreakpointLog: a("debug-breakpoint-log", 60075),
		debugBreakpointLogDisabled: a("debug-breakpoint-log-disabled", 60075),
		briefcase: a("briefcase", 60076),
		broadcast: a("broadcast", 60077),
		browser: a("browser", 60078),
		bug: a("bug", 60079),
		calendar: a("calendar", 60080),
		caseSensitive: a("case-sensitive", 60081),
		check: a("check", 60082),
		checklist: a("checklist", 60083),
		chevronDown: a("chevron-down", 60084),
		chevronLeft: a("chevron-left", 60085),
		chevronRight: a("chevron-right", 60086),
		chevronUp: a("chevron-up", 60087),
		chromeClose: a("chrome-close", 60088),
		chromeMaximize: a("chrome-maximize", 60089),
		chromeMinimize: a("chrome-minimize", 60090),
		chromeRestore: a("chrome-restore", 60091),
		circleOutline: a("circle-outline", 60092),
		circle: a("circle", 60092),
		debugBreakpointUnverified: a("debug-breakpoint-unverified", 60092),
		terminalDecorationIncomplete: a("terminal-decoration-incomplete", 60092),
		circleSlash: a("circle-slash", 60093),
		circuitBoard: a("circuit-board", 60094),
		clearAll: a("clear-all", 60095),
		clippy: a("clippy", 60096),
		closeAll: a("close-all", 60097),
		cloudDownload: a("cloud-download", 60098),
		cloudUpload: a("cloud-upload", 60099),
		code: a("code", 60100),
		collapseAll: a("collapse-all", 60101),
		colorMode: a("color-mode", 60102),
		commentDiscussion: a("comment-discussion", 60103),
		creditCard: a("credit-card", 60105),
		dash: a("dash", 60108),
		dashboard: a("dashboard", 60109),
		database: a("database", 60110),
		debugContinue: a("debug-continue", 60111),
		debugDisconnect: a("debug-disconnect", 60112),
		debugPause: a("debug-pause", 60113),
		debugRestart: a("debug-restart", 60114),
		debugStart: a("debug-start", 60115),
		debugStepInto: a("debug-step-into", 60116),
		debugStepOut: a("debug-step-out", 60117),
		debugStepOver: a("debug-step-over", 60118),
		debugStop: a("debug-stop", 60119),
		debug: a("debug", 60120),
		deviceCameraVideo: a("device-camera-video", 60121),
		deviceCamera: a("device-camera", 60122),
		deviceMobile: a("device-mobile", 60123),
		diffAdded: a("diff-added", 60124),
		diffIgnored: a("diff-ignored", 60125),
		diffModified: a("diff-modified", 60126),
		diffRemoved: a("diff-removed", 60127),
		diffRenamed: a("diff-renamed", 60128),
		diff: a("diff", 60129),
		diffSidebyside: a("diff-sidebyside", 60129),
		discard: a("discard", 60130),
		editorLayout: a("editor-layout", 60131),
		emptyWindow: a("empty-window", 60132),
		exclude: a("exclude", 60133),
		extensions: a("extensions", 60134),
		eyeClosed: a("eye-closed", 60135),
		fileBinary: a("file-binary", 60136),
		fileCode: a("file-code", 60137),
		fileMedia: a("file-media", 60138),
		filePdf: a("file-pdf", 60139),
		fileSubmodule: a("file-submodule", 60140),
		fileSymlinkDirectory: a("file-symlink-directory", 60141),
		fileSymlinkFile: a("file-symlink-file", 60142),
		fileZip: a("file-zip", 60143),
		files: a("files", 60144),
		filter: a("filter", 60145),
		flame: a("flame", 60146),
		foldDown: a("fold-down", 60147),
		foldUp: a("fold-up", 60148),
		fold: a("fold", 60149),
		folderActive: a("folder-active", 60150),
		folderOpened: a("folder-opened", 60151),
		gear: a("gear", 60152),
		gift: a("gift", 60153),
		gistSecret: a("gist-secret", 60154),
		gist: a("gist", 60155),
		gitCommit: a("git-commit", 60156),
		gitCompare: a("git-compare", 60157),
		compareChanges: a("compare-changes", 60157),
		gitMerge: a("git-merge", 60158),
		githubAction: a("github-action", 60159),
		githubAlt: a("github-alt", 60160),
		globe: a("globe", 60161),
		grabber: a("grabber", 60162),
		graph: a("graph", 60163),
		gripper: a("gripper", 60164),
		heart: a("heart", 60165),
		home: a("home", 60166),
		horizontalRule: a("horizontal-rule", 60167),
		hubot: a("hubot", 60168),
		inbox: a("inbox", 60169),
		issueReopened: a("issue-reopened", 60171),
		issues: a("issues", 60172),
		italic: a("italic", 60173),
		jersey: a("jersey", 60174),
		json: a("json", 60175),
		bracket: a("bracket", 60175),
		kebabVertical: a("kebab-vertical", 60176),
		key: a("key", 60177),
		law: a("law", 60178),
		lightbulbAutofix: a("lightbulb-autofix", 60179),
		linkExternal: a("link-external", 60180),
		link: a("link", 60181),
		listOrdered: a("list-ordered", 60182),
		listUnordered: a("list-unordered", 60183),
		liveShare: a("live-share", 60184),
		loading: a("loading", 60185),
		location: a("location", 60186),
		mailRead: a("mail-read", 60187),
		mail: a("mail", 60188),
		markdown: a("markdown", 60189),
		megaphone: a("megaphone", 60190),
		mention: a("mention", 60191),
		milestone: a("milestone", 60192),
		gitPullRequestMilestone: a("git-pull-request-milestone", 60192),
		mortarBoard: a("mortar-board", 60193),
		move: a("move", 60194),
		multipleWindows: a("multiple-windows", 60195),
		mute: a("mute", 60196),
		noNewline: a("no-newline", 60197),
		note: a("note", 60198),
		octoface: a("octoface", 60199),
		openPreview: a("open-preview", 60200),
		package: a("package", 60201),
		paintcan: a("paintcan", 60202),
		pin: a("pin", 60203),
		play: a("play", 60204),
		run: a("run", 60204),
		plug: a("plug", 60205),
		preserveCase: a("preserve-case", 60206),
		preview: a("preview", 60207),
		project: a("project", 60208),
		pulse: a("pulse", 60209),
		question: a("question", 60210),
		quote: a("quote", 60211),
		radioTower: a("radio-tower", 60212),
		reactions: a("reactions", 60213),
		references: a("references", 60214),
		refresh: a("refresh", 60215),
		regex: a("regex", 60216),
		remoteExplorer: a("remote-explorer", 60217),
		remote: a("remote", 60218),
		remove: a("remove", 60219),
		replaceAll: a("replace-all", 60220),
		replace: a("replace", 60221),
		repoClone: a("repo-clone", 60222),
		repoForcePush: a("repo-force-push", 60223),
		repoPull: a("repo-pull", 60224),
		repoPush: a("repo-push", 60225),
		report: a("report", 60226),
		requestChanges: a("request-changes", 60227),
		rocket: a("rocket", 60228),
		rootFolderOpened: a("root-folder-opened", 60229),
		rootFolder: a("root-folder", 60230),
		rss: a("rss", 60231),
		ruby: a("ruby", 60232),
		saveAll: a("save-all", 60233),
		saveAs: a("save-as", 60234),
		save: a("save", 60235),
		screenFull: a("screen-full", 60236),
		screenNormal: a("screen-normal", 60237),
		searchStop: a("search-stop", 60238),
		server: a("server", 60240),
		settingsGear: a("settings-gear", 60241),
		settings: a("settings", 60242),
		shield: a("shield", 60243),
		smiley: a("smiley", 60244),
		sortPrecedence: a("sort-precedence", 60245),
		splitHorizontal: a("split-horizontal", 60246),
		splitVertical: a("split-vertical", 60247),
		squirrel: a("squirrel", 60248),
		starFull: a("star-full", 60249),
		starHalf: a("star-half", 60250),
		symbolClass: a("symbol-class", 60251),
		symbolColor: a("symbol-color", 60252),
		symbolConstant: a("symbol-constant", 60253),
		symbolEnumMember: a("symbol-enum-member", 60254),
		symbolField: a("symbol-field", 60255),
		symbolFile: a("symbol-file", 60256),
		symbolInterface: a("symbol-interface", 60257),
		symbolKeyword: a("symbol-keyword", 60258),
		symbolMisc: a("symbol-misc", 60259),
		symbolOperator: a("symbol-operator", 60260),
		symbolProperty: a("symbol-property", 60261),
		wrench: a("wrench", 60261),
		wrenchSubaction: a("wrench-subaction", 60261),
		symbolSnippet: a("symbol-snippet", 60262),
		tasklist: a("tasklist", 60263),
		telescope: a("telescope", 60264),
		textSize: a("text-size", 60265),
		threeBars: a("three-bars", 60266),
		thumbsdown: a("thumbsdown", 60267),
		thumbsup: a("thumbsup", 60268),
		tools: a("tools", 60269),
		triangleDown: a("triangle-down", 60270),
		triangleLeft: a("triangle-left", 60271),
		triangleRight: a("triangle-right", 60272),
		triangleUp: a("triangle-up", 60273),
		twitter: a("twitter", 60274),
		unfold: a("unfold", 60275),
		unlock: a("unlock", 60276),
		unmute: a("unmute", 60277),
		unverified: a("unverified", 60278),
		verified: a("verified", 60279),
		versions: a("versions", 60280),
		vmActive: a("vm-active", 60281),
		vmOutline: a("vm-outline", 60282),
		vmRunning: a("vm-running", 60283),
		watch: a("watch", 60284),
		whitespace: a("whitespace", 60285),
		wholeWord: a("whole-word", 60286),
		window: a("window", 60287),
		wordWrap: a("word-wrap", 60288),
		zoomIn: a("zoom-in", 60289),
		zoomOut: a("zoom-out", 60290),
		listFilter: a("list-filter", 60291),
		listFlat: a("list-flat", 60292),
		listSelection: a("list-selection", 60293),
		selection: a("selection", 60293),
		listTree: a("list-tree", 60294),
		debugBreakpointFunctionUnverified: a("debug-breakpoint-function-unverified", 60295),
		debugBreakpointFunction: a("debug-breakpoint-function", 60296),
		debugBreakpointFunctionDisabled: a("debug-breakpoint-function-disabled", 60296),
		debugStackframeActive: a("debug-stackframe-active", 60297),
		circleSmallFilled: a("circle-small-filled", 60298),
		debugStackframeDot: a("debug-stackframe-dot", 60298),
		terminalDecorationMark: a("terminal-decoration-mark", 60298),
		debugStackframe: a("debug-stackframe", 60299),
		debugStackframeFocused: a("debug-stackframe-focused", 60299),
		debugBreakpointUnsupported: a("debug-breakpoint-unsupported", 60300),
		symbolString: a("symbol-string", 60301),
		debugReverseContinue: a("debug-reverse-continue", 60302),
		debugStepBack: a("debug-step-back", 60303),
		debugRestartFrame: a("debug-restart-frame", 60304),
		debugAlt: a("debug-alt", 60305),
		callIncoming: a("call-incoming", 60306),
		callOutgoing: a("call-outgoing", 60307),
		menu: a("menu", 60308),
		expandAll: a("expand-all", 60309),
		feedback: a("feedback", 60310),
		gitPullRequestReviewer: a("git-pull-request-reviewer", 60310),
		groupByRefType: a("group-by-ref-type", 60311),
		ungroupByRefType: a("ungroup-by-ref-type", 60312),
		account: a("account", 60313),
		gitPullRequestAssignee: a("git-pull-request-assignee", 60313),
		bellDot: a("bell-dot", 60314),
		debugConsole: a("debug-console", 60315),
		library: a("library", 60316),
		output: a("output", 60317),
		runAll: a("run-all", 60318),
		syncIgnored: a("sync-ignored", 60319),
		pinned: a("pinned", 60320),
		githubInverted: a("github-inverted", 60321),
		serverProcess: a("server-process", 60322),
		serverEnvironment: a("server-environment", 60323),
		pass: a("pass", 60324),
		issueClosed: a("issue-closed", 60324),
		stopCircle: a("stop-circle", 60325),
		playCircle: a("play-circle", 60326),
		record: a("record", 60327),
		debugAltSmall: a("debug-alt-small", 60328),
		vmConnect: a("vm-connect", 60329),
		cloud: a("cloud", 60330),
		merge: a("merge", 60331),
		export: a("export", 60332),
		graphLeft: a("graph-left", 60333),
		magnet: a("magnet", 60334),
		notebook: a("notebook", 60335),
		redo: a("redo", 60336),
		checkAll: a("check-all", 60337),
		pinnedDirty: a("pinned-dirty", 60338),
		passFilled: a("pass-filled", 60339),
		circleLargeFilled: a("circle-large-filled", 60340),
		circleLarge: a("circle-large", 60341),
		circleLargeOutline: a("circle-large-outline", 60341),
		combine: a("combine", 60342),
		gather: a("gather", 60342),
		table: a("table", 60343),
		variableGroup: a("variable-group", 60344),
		typeHierarchy: a("type-hierarchy", 60345),
		typeHierarchySub: a("type-hierarchy-sub", 60346),
		typeHierarchySuper: a("type-hierarchy-super", 60347),
		gitPullRequestCreate: a("git-pull-request-create", 60348),
		runAbove: a("run-above", 60349),
		runBelow: a("run-below", 60350),
		notebookTemplate: a("notebook-template", 60351),
		debugRerun: a("debug-rerun", 60352),
		workspaceTrusted: a("workspace-trusted", 60353),
		workspaceUntrusted: a("workspace-untrusted", 60354),
		workspaceUnknown: a("workspace-unknown", 60355),
		terminalCmd: a("terminal-cmd", 60356),
		terminalDebian: a("terminal-debian", 60357),
		terminalLinux: a("terminal-linux", 60358),
		terminalPowershell: a("terminal-powershell", 60359),
		terminalTmux: a("terminal-tmux", 60360),
		terminalUbuntu: a("terminal-ubuntu", 60361),
		terminalBash: a("terminal-bash", 60362),
		arrowSwap: a("arrow-swap", 60363),
		copy: a("copy", 60364),
		personAdd: a("person-add", 60365),
		filterFilled: a("filter-filled", 60366),
		wand: a("wand", 60367),
		debugLineByLine: a("debug-line-by-line", 60368),
		inspect: a("inspect", 60369),
		layers: a("layers", 60370),
		layersDot: a("layers-dot", 60371),
		layersActive: a("layers-active", 60372),
		compass: a("compass", 60373),
		compassDot: a("compass-dot", 60374),
		compassActive: a("compass-active", 60375),
		azure: a("azure", 60376),
		issueDraft: a("issue-draft", 60377),
		gitPullRequestClosed: a("git-pull-request-closed", 60378),
		gitPullRequestDraft: a("git-pull-request-draft", 60379),
		debugAll: a("debug-all", 60380),
		debugCoverage: a("debug-coverage", 60381),
		runErrors: a("run-errors", 60382),
		folderLibrary: a("folder-library", 60383),
		debugContinueSmall: a("debug-continue-small", 60384),
		beakerStop: a("beaker-stop", 60385),
		graphLine: a("graph-line", 60386),
		graphScatter: a("graph-scatter", 60387),
		pieChart: a("pie-chart", 60388),
		bracketDot: a("bracket-dot", 60389),
		bracketError: a("bracket-error", 60390),
		lockSmall: a("lock-small", 60391),
		azureDevops: a("azure-devops", 60392),
		verifiedFilled: a("verified-filled", 60393),
		newline: a("newline", 60394),
		layout: a("layout", 60395),
		layoutActivitybarLeft: a("layout-activitybar-left", 60396),
		layoutActivitybarRight: a("layout-activitybar-right", 60397),
		layoutPanelLeft: a("layout-panel-left", 60398),
		layoutPanelCenter: a("layout-panel-center", 60399),
		layoutPanelJustify: a("layout-panel-justify", 60400),
		layoutPanelRight: a("layout-panel-right", 60401),
		layoutPanel: a("layout-panel", 60402),
		layoutSidebarLeft: a("layout-sidebar-left", 60403),
		layoutSidebarRight: a("layout-sidebar-right", 60404),
		layoutStatusbar: a("layout-statusbar", 60405),
		layoutMenubar: a("layout-menubar", 60406),
		layoutCentered: a("layout-centered", 60407),
		target: a("target", 60408),
		indent: a("indent", 60409),
		recordSmall: a("record-small", 60410),
		errorSmall: a("error-small", 60411),
		terminalDecorationError: a("terminal-decoration-error", 60411),
		arrowCircleDown: a("arrow-circle-down", 60412),
		arrowCircleLeft: a("arrow-circle-left", 60413),
		arrowCircleRight: a("arrow-circle-right", 60414),
		arrowCircleUp: a("arrow-circle-up", 60415),
		layoutSidebarRightOff: a("layout-sidebar-right-off", 60416),
		layoutPanelOff: a("layout-panel-off", 60417),
		layoutSidebarLeftOff: a("layout-sidebar-left-off", 60418),
		blank: a("blank", 60419),
		heartFilled: a("heart-filled", 60420),
		map: a("map", 60421),
		mapHorizontal: a("map-horizontal", 60421),
		foldHorizontal: a("fold-horizontal", 60421),
		mapFilled: a("map-filled", 60422),
		mapHorizontalFilled: a("map-horizontal-filled", 60422),
		foldHorizontalFilled: a("fold-horizontal-filled", 60422),
		circleSmall: a("circle-small", 60423),
		bellSlash: a("bell-slash", 60424),
		bellSlashDot: a("bell-slash-dot", 60425),
		commentUnresolved: a("comment-unresolved", 60426),
		gitPullRequestGoToChanges: a("git-pull-request-go-to-changes", 60427),
		gitPullRequestNewChanges: a("git-pull-request-new-changes", 60428),
		searchFuzzy: a("search-fuzzy", 60429),
		commentDraft: a("comment-draft", 60430),
		send: a("send", 60431),
		sparkle: a("sparkle", 60432),
		insert: a("insert", 60433),
		mic: a("mic", 60434),
		thumbsdownFilled: a("thumbsdown-filled", 60435),
		thumbsupFilled: a("thumbsup-filled", 60436),
		coffee: a("coffee", 60437),
		snake: a("snake", 60438),
		game: a("game", 60439),
		vr: a("vr", 60440),
		chip: a("chip", 60441),
		piano: a("piano", 60442),
		music: a("music", 60443),
		micFilled: a("mic-filled", 60444),
		repoFetch: a("repo-fetch", 60445),
		copilot: a("copilot", 60446),
		lightbulbSparkle: a("lightbulb-sparkle", 60447),
		robot: a("robot", 60448),
		sparkleFilled: a("sparkle-filled", 60449),
		diffSingle: a("diff-single", 60450),
		diffMultiple: a("diff-multiple", 60451),
		surroundWith: a("surround-with", 60452),
		share: a("share", 60453),
		gitStash: a("git-stash", 60454),
		gitStashApply: a("git-stash-apply", 60455),
		gitStashPop: a("git-stash-pop", 60456),
		vscode: a("vscode", 60457),
		vscodeInsiders: a("vscode-insiders", 60458),
		codeOss: a("code-oss", 60459),
		runCoverage: a("run-coverage", 60460),
		runAllCoverage: a("run-all-coverage", 60461),
		coverage: a("coverage", 60462),
		githubProject: a("github-project", 60463),
		mapVertical: a("map-vertical", 60464),
		foldVertical: a("fold-vertical", 60464),
		mapVerticalFilled: a("map-vertical-filled", 60465),
		foldVerticalFilled: a("fold-vertical-filled", 60465),
		goToSearch: a("go-to-search", 60466),
		percentage: a("percentage", 60467),
		sortPercentage: a("sort-percentage", 60467),
		attach: a("attach", 60468),
		goToEditingSession: a("go-to-editing-session", 60469),
		editSession: a("edit-session", 60470),
		codeReview: a("code-review", 60471),
		copilotWarning: a("copilot-warning", 60472),
		python: a("python", 60473),
		copilotLarge: a("copilot-large", 60474),
		copilotWarningLarge: a("copilot-warning-large", 60475),
		keyboardTab: a("keyboard-tab", 60476),
		copilotBlocked: a("copilot-blocked", 60477),
		copilotNotConnected: a("copilot-not-connected", 60478),
		flag: a("flag", 60479),
		lightbulbEmpty: a("lightbulb-empty", 60480),
		symbolMethodArrow: a("symbol-method-arrow", 60481),
		copilotUnavailable: a("copilot-unavailable", 60482),
		repoPinned: a("repo-pinned", 60483),
		keyboardTabAbove: a("keyboard-tab-above", 60484),
		keyboardTabBelow: a("keyboard-tab-below", 60485),
		gitPullRequestDone: a("git-pull-request-done", 60486),
		mcp: a("mcp", 60487),
		extensionsLarge: a("extensions-large", 60488),
		layoutPanelDock: a("layout-panel-dock", 60489),
		layoutSidebarLeftDock: a("layout-sidebar-left-dock", 60490),
		layoutSidebarRightDock: a("layout-sidebar-right-dock", 60491),
		copilotInProgress: a("copilot-in-progress", 60492),
		copilotError: a("copilot-error", 60493),
		copilotSuccess: a("copilot-success", 60494),
		chatSparkle: a("chat-sparkle", 60495),
		searchSparkle: a("search-sparkle", 60496),
		editSparkle: a("edit-sparkle", 60497),
		copilotSnooze: a("copilot-snooze", 60498),
		sendToRemoteAgent: a("send-to-remote-agent", 60499),
		commentDiscussionSparkle: a("comment-discussion-sparkle", 60500),
		chatSparkleWarning: a("chat-sparkle-warning", 60501),
		chatSparkleError: a("chat-sparkle-error", 60502),
		collection: a("collection", 60503),
		newCollection: a("new-collection", 60504),
		thinking: a("thinking", 60505),
		build: a("build", 60506),
		commentDiscussionQuote: a("comment-discussion-quote", 60507),
		cursor: a("cursor", 60508),
		eraser: a("eraser", 60509),
		fileText: a("file-text", 60510),
		quotes: a("quotes", 60512),
		rename: a("rename", 60513),
		runWithDeps: a("run-with-deps", 60514),
		debugConnected: a("debug-connected", 60515),
		strikethrough: a("strikethrough", 60516),
		openInProduct: a("open-in-product", 60517),
		indexZero: a("index-zero", 60518),
		agent: a("agent", 60519),
		editCode: a("edit-code", 60520),
		repoSelected: a("repo-selected", 60521),
		skip: a("skip", 60522),
		mergeInto: a("merge-into", 60523),
		gitBranchChanges: a("git-branch-changes", 60524),
		gitBranchStagedChanges: a("git-branch-staged-changes", 60525),
		gitBranchConflicts: a("git-branch-conflicts", 60526),
		gitBranch: a("git-branch", 60527),
		gitBranchCreate: a("git-branch-create", 60527),
		gitBranchDelete: a("git-branch-delete", 60527),
		searchLarge: a("search-large", 60528),
		terminalGitBash: a("terminal-git-bash", 60529),
		windowActive: a("window-active", 60530),
		forward: a("forward", 60531),
		download: a("download", 60532),
		clockface: a("clockface", 60533),
		unarchive: a("unarchive", 60534),
		sessionInProgress: a("session-in-progress", 60535),
		collectionSmall: a("collection-small", 60536),
		vmSmall: a("vm-small", 60537),
		cloudSmall: a("cloud-small", 60538),
		addSmall: a("add-small", 60539),
		removeSmall: a("remove-small", 60540),
		worktreeSmall: a("worktree-small", 60541),
		worktree: a("worktree", 60542),
		screenCut: a("screen-cut", 60543),
		ask: a("ask", 60544),
		openai: a("openai", 60545),
		claude: a("claude", 60546),
		openInWindow: a("open-in-window", 60547),
		newSession: a("new-session", 60548),
		terminalSecure: a("terminal-secure", 60549),
		chatImport: a("chat-import", 60550),
		chatExport: a("chat-export", 60551),
		shareWindow: a("share-window", 60552),
		circleSlashCompact: a("circle-slash-compact", 60553),
		copilotCompact: a("copilot-compact", 60554),
		folderOpenedCompact: a("folder-opened-compact", 60555),
		folderCompact: a("folder-compact", 60556),
		gearCompact: a("gear-compact", 60557),
		gitBranchCompact: a("git-branch-compact", 60558),
		libraryCompact: a("library-compact", 60559),
		recordKeysCompact: a("record-keys-compact", 60560),
		remoteCompact: a("remote-compact", 60561),
		repoForkedCompact: a("repo-forked-compact", 60562),
		repoCompact: a("repo-compact", 60563),
		shieldCompact: a("shield-compact", 60564),
		sparkleCompact: a("sparkle-compact", 60565),
		symbolColorCompact: a("symbol-color-compact", 60566),
		windowCompact: a("window-compact", 60567),
		errorCompact: a("error-compact", 60568),
		warningCompact: a("warning-compact", 60569),
		passCompact: a("pass-compact", 60570),
		important: a("important", 60571),
		importantCompact: a("important-compact", 60572),
		rocketCompact: a("rocket-compact", 60573),
		unpin: a("unpin", 60574),
		addCompact: a("add-compact", 60575),
		attachCompact: a("attach-compact", 60576),
		beakerCompact: a("beaker-compact", 60577),
		checkCompact: a("check-compact", 60578),
		checklistCompact: a("checklist-compact", 60579),
		chevronDownCompact: a("chevron-down-compact", 60580),
		chevronLeftCompact: a("chevron-left-compact", 60581),
		chevronRightCompact: a("chevron-right-compact", 60582),
		chevronUpCompact: a("chevron-up-compact", 60583),
		circleFilledCompact: a("circle-filled-compact", 60584),
		circleSmallFilledCompact: a("circle-small-filled-compact", 60585),
		closeCompact: a("close-compact", 60586),
		collapseAllCompact: a("collapse-all-compact", 60587),
		commentCompact: a("comment-compact", 60588),
		commentUnresolvedCompact: a("comment-unresolved-compact", 60589),
		debugConnectedCompact: a("debug-connected-compact", 60590),
		debugDisconnectCompact: a("debug-disconnect-compact", 60591),
		editCompact: a("edit-compact", 60592),
		fileMediaCompact: a("file-media-compact", 60593),
		gitFetch: a("git-fetch", 60594),
		lightbulbCompact: a("lightbulb-compact", 60595),
		loadingCompact: a("loading-compact", 60596),
		passFilledCompact: a("pass-filled-compact", 60597),
		projectCompact: a("project-compact", 60598),
		refreshCompact: a("refresh-compact", 60599),
		searchCompact: a("search-compact", 60600),
		sessionInProgressCompact: a("session-in-progress-compact", 60601),
		syncCompact: a("sync-compact", 60602),
		terminalCompact: a("terminal-compact", 60603),
		vmPending: a("vm-pending", 60604),
		worktreeCompact: a("worktree-compact", 60605),
		developerTools: a("developer-tools", 60606),
		cloudCompact: a("cloud-compact", 60607),
		agentCompact: a("agent-compact", 60608),
		askCompact: a("ask-compact", 60609),
		settingsCompact: a("settings-compact", 60610),
		vmCompact: a("vm-compact", 60611),
		runCompact: a("run-compact", 60612),
		gitPullRequestComment: a("git-pull-request-comment", 60613),
		gitPullRequestError: a("git-pull-request-error", 60614),
		rightPanelHide: a("right-panel-hide", 60615),
		rightPanelShow: a("right-panel-show", 60616),
		vscodeInsidersOutline: a("vscode-insiders-outline", 60617),
		vscodeOutline: a("vscode-outline", 60618),
		voiceMode: a("voice-mode", 60619),
		voiceModeCompact: a("voice-mode-compact", 60620),
		micDownload: a("mic-download", 60621),
		micDownloadCompact: a("mic-download-compact", 60622),
		voiceModeDownload: a("voice-mode-download", 60623),
		voiceModeDownloadCompact: a("voice-mode-download-compact", 60624),
		googleGemini: a("google-gemini", 60625),
		kimi: a("kimi", 60626),
		microsoft: a("microsoft", 60627),
		fish1Happy: a("fish1-happy", 60628),
		fish1Neutral: a("fish1-neutral", 60629),
		fish1Sad: a("fish1-sad", 60630),
		fish1VerySad: a("fish1-very-sad", 60631),
		fish2Happy: a("fish2-happy", 60632),
		fish2Neutral: a("fish2-neutral", 60633),
		fish2Sad: a("fish2-sad", 60634),
		fish2VerySad: a("fish2-very-sad", 60635),
		fish3Happy: a("fish3-happy", 60636),
		fish3Neutral: a("fish3-neutral", 60637),
		fish3Sad: a("fish3-sad", 60638),
		fish3VerySad: a("fish3-very-sad", 60639),
		fish4Happy: a("fish4-happy", 60640),
		fish4Neutral: a("fish4-neutral", 60641),
		fish4Sad: a("fish4-sad", 60642),
		fish4VerySad: a("fish4-very-sad", 60643),
		personVoice: a("person-voice", 60644),
		personVoiceCompact: a("person-voice-compact", 60645),
		personVoiceFilled: a("person-voice-filled", 60646),
		personVoiceFilledCompact: a("person-voice-filled-compact", 60647),
		cloudDownloadCompact: a("cloud-download-compact", 60648),
		cloudUploadCompact: a("cloud-upload-compact", 60649),
		micCompact: a("mic-compact", 60650),
		arrowUpCompact: a("arrow-up-compact", 60651),
		xai: a("xai", 60652),
		arrowCircleUpSparkle: a("arrow-circle-up-sparkle", 60653),
		closeSmall: a("close-small", 60654),
		bookCompact: a("book-compact", 60655),
		micOff: a("mic-off", 60656),
		micOffCompact: a("mic-off-compact", 60657),
		copilotDot: a("copilot-dot", 60658),
		copilotDotCompact: a("copilot-dot-compact", 60659),
		layoutDensityCompact: a("layout-density-compact", 60660),
		layoutDensityDefault: a("layout-density-default", 60661),
		gripperCorner: a("gripper-corner", 60662),
		meteredConnection: a("metered-connection", 60663),
		reportQuestion: a("report-question", 60664),
		trophy: a("trophy", 60665)
	}, al = {
		dialogError: a("dialog-error", "error"),
		dialogWarning: a("dialog-warning", "warning"),
		dialogInfo: a("dialog-info", "info"),
		dialogClose: a("dialog-close", "close"),
		treeItemExpanded: a("tree-item-expanded", "chevron-down"),
		treeFilterOnTypeOn: a("tree-filter-on-type-on", "list-filter"),
		treeFilterOnTypeOff: a("tree-filter-on-type-off", "list-selection"),
		treeFilterClear: a("tree-filter-clear", "close"),
		treeItemLoading: a("tree-item-loading", "loading"),
		menuSelection: a("menu-selection", "check"),
		menuSubmenu: a("menu-submenu", "chevron-right"),
		menuBarMore: a("menubar-more", "more"),
		scrollbarButtonLeft: a("scrollbar-button-left", "triangle-left"),
		scrollbarButtonRight: a("scrollbar-button-right", "triangle-right"),
		scrollbarButtonUp: a("scrollbar-button-up", "triangle-up"),
		scrollbarButtonDown: a("scrollbar-button-down", "triangle-down"),
		toolBarMore: a("toolbar-more", "more"),
		quickInputBack: a("quick-input-back", "arrow-left"),
		dropDownButton: a("drop-down-button", 60084),
		symbolCustomColor: a("symbol-customcolor", 60252),
		exportIcon: a("export", 60332),
		workspaceUnspecified: a("workspace-unspecified", 60355),
		newLine: a("newline", 60394),
		thumbsDownFilled: a("thumbsdown-filled", 60435),
		thumbsUpFilled: a("thumbsup-filled", 60436),
		gitFetch: a("git-fetch", 60445),
		lightbulbSparkleAutofix: a("lightbulb-sparkle-autofix", 60447),
		debugBreakpointPending: a("debug-breakpoint-pending", 60377),
		chatImport: a("chat-import", 60550),
		chatExport: a("chat-export", 60551),
		compare: a("compare", 60666),
		gitBranchCheckout: a("git-branch-checkout", 60667)
	}, I = {
		...il,
		...al
	};
	var ol = class {
		constructor() {
			this._tokenizationSupports = /* @__PURE__ */ new Map(), this._factories = /* @__PURE__ */ new Map(), this._onDidChange = new ve(), this.onDidChange = this._onDidChange.event, this._colorMap = null;
		}
		handleChange(e) {
			this._onDidChange.fire({
				changedLanguages: e,
				changedColorMap: !1
			});
		}
		register(e, t) {
			return this._tokenizationSupports.set(e, t), this.handleChange([e]), Ke(() => {
				this._tokenizationSupports.get(e) === t && (this._tokenizationSupports.delete(e), this.handleChange([e]));
			});
		}
		get(e) {
			return this._tokenizationSupports.get(e) || null;
		}
		registerFactory(e, t) {
			this._factories.get(e)?.dispose();
			const n = new ll(this, e, t);
			return this._factories.set(e, n), Ke(() => {
				const r = this._factories.get(e);
				!r || r !== n || (this._factories.delete(e), r.dispose());
			});
		}
		async getOrCreate(e) {
			const t = this.get(e);
			if (t) return t;
			const n = this._factories.get(e);
			return !n || n.isResolved ? null : (await n.resolve(), this.get(e));
		}
		isResolved(e) {
			if (this.get(e)) return !0;
			const t = this._factories.get(e);
			return !!(!t || t.isResolved);
		}
		setColorMap(e) {
			this._colorMap = e, this._onDidChange.fire({
				changedLanguages: Array.from(this._tokenizationSupports.keys()),
				changedColorMap: !0
			});
		}
		getColorMap() {
			return this._colorMap;
		}
		getDefaultBackground() {
			return this._colorMap && this._colorMap.length > 2 ? this._colorMap[2] : null;
		}
	}, ll = class extends Ve {
		get isResolved() {
			return this._isResolved;
		}
		constructor(e, t, n) {
			super(), this._registry = e, this._languageId = t, this._factory = n, this._isDisposed = !1, this._resolvePromise = null, this._isResolved = !1;
		}
		dispose() {
			this._isDisposed = !0, super.dispose();
		}
		async resolve() {
			return this._resolvePromise || (this._resolvePromise = this._create()), this._resolvePromise;
		}
		async _create() {
			const e = await this._factory.tokenizationSupport;
			this._isResolved = !0, e && !this._isDisposed && this._register(this._registry.register(this._languageId, e));
		}
	}, He, ul = class {
		constructor(e, t, n) {
			this.offset = e, this.type = t, this.language = n, this._tokenBrand = void 0;
		}
		toString() {
			return "(" + this.offset + ", " + this.type + ")";
		}
	}, Fs;
	(function(e) {
		e[e.Increase = 0] = "Increase", e[e.Decrease = 1] = "Decrease";
	})(Fs || (Fs = {}));
	var qs;
	(function(e) {
		const t = /* @__PURE__ */ new Map();
		t.set(0, I.symbolMethod), t.set(1, I.symbolFunction), t.set(2, I.symbolConstructor), t.set(3, I.symbolField), t.set(4, I.symbolVariable), t.set(5, I.symbolClass), t.set(6, I.symbolStruct), t.set(7, I.symbolInterface), t.set(8, I.symbolModule), t.set(9, I.symbolProperty), t.set(10, I.symbolEvent), t.set(11, I.symbolOperator), t.set(12, I.symbolUnit), t.set(13, I.symbolValue), t.set(15, I.symbolEnum), t.set(14, I.symbolConstant), t.set(16, I.symbolEnumMember), t.set(17, I.symbolKeyword), t.set(28, I.symbolSnippet), t.set(18, I.symbolText), t.set(19, I.symbolColor), t.set(20, I.symbolFile), t.set(21, I.symbolReference), t.set(22, I.symbolCustomColor), t.set(23, I.symbolFolder), t.set(24, I.symbolTypeParameter), t.set(25, I.account), t.set(26, I.issues), t.set(27, I.tools);
		function n(o) {
			let l = t.get(o);
			return l || (console.info("No codicon found for CompletionItemKind " + o), l = I.symbolProperty), l;
		}
		e.toIcon = n;
		function r(o) {
			switch (o) {
				case 0: return F(785, "Method");
				case 1: return F(786, "Function");
				case 2: return F(787, "Constructor");
				case 3: return F(788, "Field");
				case 4: return F(789, "Variable");
				case 5: return F(790, "Class");
				case 6: return F(791, "Struct");
				case 7: return F(792, "Interface");
				case 8: return F(793, "Module");
				case 9: return F(794, "Property");
				case 10: return F(795, "Event");
				case 11: return F(796, "Operator");
				case 12: return F(797, "Unit");
				case 13: return F(798, "Value");
				case 14: return F(799, "Constant");
				case 15: return F(800, "Enum");
				case 16: return F(801, "Enum Member");
				case 17: return F(802, "Keyword");
				case 18: return F(803, "Text");
				case 19: return F(804, "Color");
				case 20: return F(805, "File");
				case 21: return F(806, "Reference");
				case 22: return F(807, "Custom Color");
				case 23: return F(808, "Folder");
				case 24: return F(809, "Type Parameter");
				case 25: return F(810, "User");
				case 26: return F(811, "Issue");
				case 27: return F(812, "Tool");
				case 28: return F(813, "Snippet");
				default: return "";
			}
		}
		e.toLabel = r;
		const s = /* @__PURE__ */ new Map();
		s.set("method", 0), s.set("function", 1), s.set("constructor", 2), s.set("field", 3), s.set("variable", 4), s.set("class", 5), s.set("struct", 6), s.set("interface", 7), s.set("module", 8), s.set("property", 9), s.set("event", 10), s.set("operator", 11), s.set("unit", 12), s.set("value", 13), s.set("constant", 14), s.set("enum", 15), s.set("enum-member", 16), s.set("enumMember", 16), s.set("keyword", 17), s.set("snippet", 28), s.set("text", 18), s.set("color", 19), s.set("file", 20), s.set("reference", 21), s.set("customcolor", 22), s.set("folder", 23), s.set("type-parameter", 24), s.set("typeParameter", 24), s.set("account", 25), s.set("issue", 26), s.set("tool", 27);
		function i(o, l) {
			let u = s.get(o);
			return typeof u > "u" && !l && (u = 9), u;
		}
		e.fromString = i;
	})(qs || (qs = {}));
	var Bs;
	(function(e) {
		e[e.Automatic = 0] = "Automatic", e[e.Explicit = 1] = "Explicit";
	})(Bs || (Bs = {}));
	var Vs;
	(function(e) {
		e[e.Code = 1] = "Code", e[e.Label = 2] = "Label";
	})(Vs || (Vs = {}));
	var $s;
	(function(e) {
		e[e.Accepted = 0] = "Accepted", e[e.Rejected = 1] = "Rejected", e[e.Ignored = 2] = "Ignored";
	})($s || ($s = {}));
	var Ws;
	(function(e) {
		e[e.Automatic = 0] = "Automatic", e[e.PasteAs = 1] = "PasteAs";
	})(Ws || (Ws = {}));
	var Us;
	(function(e) {
		e[e.Invoke = 1] = "Invoke", e[e.TriggerCharacter = 2] = "TriggerCharacter", e[e.ContentChange = 3] = "ContentChange";
	})(Us || (Us = {}));
	var Hs;
	(function(e) {
		e[e.Text = 0] = "Text", e[e.Read = 1] = "Read", e[e.Write = 2] = "Write";
	})(Hs || (Hs = {}));
	F(814, "array"), F(815, "boolean"), F(816, "class"), F(817, "constant"), F(818, "constructor"), F(819, "enumeration"), F(820, "enumeration member"), F(821, "event"), F(822, "field"), F(823, "file"), F(824, "function"), F(825, "interface"), F(826, "key"), F(827, "method"), F(828, "module"), F(829, "namespace"), F(830, "null"), F(831, "number"), F(832, "object"), F(833, "operator"), F(834, "package"), F(835, "property"), F(836, "string"), F(837, "struct"), F(838, "type parameter"), F(839, "variable");
	var zs;
	(function(e) {
		const t = /* @__PURE__ */ new Map();
		t.set(0, I.symbolFile), t.set(1, I.symbolModule), t.set(2, I.symbolNamespace), t.set(3, I.symbolPackage), t.set(4, I.symbolClass), t.set(5, I.symbolMethod), t.set(6, I.symbolProperty), t.set(7, I.symbolField), t.set(8, I.symbolConstructor), t.set(9, I.symbolEnum), t.set(10, I.symbolInterface), t.set(11, I.symbolFunction), t.set(12, I.symbolVariable), t.set(13, I.symbolConstant), t.set(14, I.symbolString), t.set(15, I.symbolNumber), t.set(16, I.symbolBoolean), t.set(17, I.symbolArray), t.set(18, I.symbolObject), t.set(19, I.symbolKey), t.set(20, I.symbolNull), t.set(21, I.symbolEnumMember), t.set(22, I.symbolStruct), t.set(23, I.symbolEvent), t.set(24, I.symbolOperator), t.set(25, I.symbolTypeParameter);
		function n(i) {
			let o = t.get(i);
			return o || (console.info("No codicon found for SymbolKind " + i), o = I.symbolProperty), o;
		}
		e.toIcon = n;
		const r = /* @__PURE__ */ new Map();
		r.set(0, 20), r.set(1, 8), r.set(2, 8), r.set(3, 8), r.set(4, 5), r.set(5, 0), r.set(6, 9), r.set(7, 3), r.set(8, 2), r.set(9, 15), r.set(10, 7), r.set(11, 1), r.set(12, 4), r.set(13, 14), r.set(14, 18), r.set(15, 13), r.set(16, 13), r.set(17, 13), r.set(18, 13), r.set(19, 17), r.set(20, 13), r.set(21, 16), r.set(22, 6), r.set(23, 10), r.set(24, 11), r.set(25, 24);
		function s(i) {
			let o = r.get(i);
			return o === void 0 && (console.info("No completion kind found for SymbolKind " + i), o = 20), o;
		}
		e.toCompletionKind = s;
	})(zs || (zs = {}));
	var Os;
	(function(e) {
		e[e.Declaration = 1] = "Declaration", e[e.Header = 2] = "Header", e[e.Implementation = 3] = "Implementation", e[e.Dependency = 4] = "Dependency", e[e.Other = 5] = "Other";
	})(Os || (Os = {}));
	var js;
	(function(e) {
		e[e.Test = 1] = "Test";
	})(js || (js = {}));
	He = class jt {
		static fromValue(t) {
			switch (t) {
				case "comment": return jt.Comment;
				case "imports": return jt.Imports;
				case "region": return jt.Region;
			}
			return new jt(t);
		}
		constructor(t) {
			this.value = t;
		}
	}, He.Comment = new He("comment"), He.Imports = new He("imports"), He.Region = new He("region");
	var Gs;
	(function(e) {
		e[e.AIGenerated = 1] = "AIGenerated";
	})(Gs || (Gs = {}));
	var Xs;
	(function(e) {
		e[e.Invoke = 0] = "Invoke", e[e.Automatic = 1] = "Automatic";
	})(Xs || (Xs = {}));
	var Qs;
	(function(e) {
		function t(n) {
			return !n || typeof n != "object" ? !1 : typeof n.id == "string" && typeof n.title == "string";
		}
		e.is = t;
	})(Qs || (Qs = {}));
	var Ys;
	(function(e) {
		e[e.Type = 1] = "Type", e[e.Parameter = 2] = "Parameter";
	})(Ys || (Ys = {}));
	new ol();
	var Js;
	(function(e) {
		e[e.Unknown = 0] = "Unknown", e[e.Disabled = 1] = "Disabled", e[e.Enabled = 2] = "Enabled";
	})(Js || (Js = {}));
	var Zs;
	(function(e) {
		e[e.Invoke = 1] = "Invoke", e[e.Auto = 2] = "Auto";
	})(Zs || (Zs = {}));
	var Ks;
	(function(e) {
		e[e.None = 0] = "None", e[e.KeepWhitespace = 1] = "KeepWhitespace", e[e.InsertAsSnippet = 4] = "InsertAsSnippet";
	})(Ks || (Ks = {}));
	var ei;
	(function(e) {
		e[e.Method = 0] = "Method", e[e.Function = 1] = "Function", e[e.Constructor = 2] = "Constructor", e[e.Field = 3] = "Field", e[e.Variable = 4] = "Variable", e[e.Class = 5] = "Class", e[e.Struct = 6] = "Struct", e[e.Interface = 7] = "Interface", e[e.Module = 8] = "Module", e[e.Property = 9] = "Property", e[e.Event = 10] = "Event", e[e.Operator = 11] = "Operator", e[e.Unit = 12] = "Unit", e[e.Value = 13] = "Value", e[e.Constant = 14] = "Constant", e[e.Enum = 15] = "Enum", e[e.EnumMember = 16] = "EnumMember", e[e.Keyword = 17] = "Keyword", e[e.Text = 18] = "Text", e[e.Color = 19] = "Color", e[e.File = 20] = "File", e[e.Reference = 21] = "Reference", e[e.Customcolor = 22] = "Customcolor", e[e.Folder = 23] = "Folder", e[e.TypeParameter = 24] = "TypeParameter", e[e.User = 25] = "User", e[e.Issue = 26] = "Issue", e[e.Tool = 27] = "Tool", e[e.Snippet = 28] = "Snippet";
	})(ei || (ei = {}));
	var ti;
	(function(e) {
		e[e.Deprecated = 1] = "Deprecated";
	})(ti || (ti = {}));
	var ni;
	(function(e) {
		e[e.Invoke = 0] = "Invoke", e[e.TriggerCharacter = 1] = "TriggerCharacter", e[e.TriggerForIncompleteCompletions = 2] = "TriggerForIncompleteCompletions";
	})(ni || (ni = {}));
	var ri;
	(function(e) {
		e[e.EXACT = 0] = "EXACT", e[e.ABOVE = 1] = "ABOVE", e[e.BELOW = 2] = "BELOW";
	})(ri || (ri = {}));
	var si;
	(function(e) {
		e[e.NotSet = 0] = "NotSet", e[e.ContentFlush = 1] = "ContentFlush", e[e.RecoverFromMarkers = 2] = "RecoverFromMarkers", e[e.Explicit = 3] = "Explicit", e[e.Paste = 4] = "Paste", e[e.Undo = 5] = "Undo", e[e.Redo = 6] = "Redo";
	})(si || (si = {}));
	var ii;
	(function(e) {
		e[e.LF = 1] = "LF", e[e.CRLF = 2] = "CRLF";
	})(ii || (ii = {}));
	var ai;
	(function(e) {
		e[e.Text = 0] = "Text", e[e.Read = 1] = "Read", e[e.Write = 2] = "Write";
	})(ai || (ai = {}));
	var oi;
	(function(e) {
		e[e.None = 0] = "None", e[e.Keep = 1] = "Keep", e[e.Brackets = 2] = "Brackets", e[e.Advanced = 3] = "Advanced", e[e.Full = 4] = "Full";
	})(oi || (oi = {}));
	var li;
	(function(e) {
		e[e.acceptSuggestionOnCommitCharacter = 0] = "acceptSuggestionOnCommitCharacter", e[e.acceptSuggestionOnEnter = 1] = "acceptSuggestionOnEnter", e[e.accessibilitySupport = 2] = "accessibilitySupport", e[e.accessibilityPageSize = 3] = "accessibilityPageSize", e[e.allowOverflow = 4] = "allowOverflow", e[e.allowVariableLineHeights = 5] = "allowVariableLineHeights", e[e.allowVariableFonts = 6] = "allowVariableFonts", e[e.allowVariableFontsInAccessibilityMode = 7] = "allowVariableFontsInAccessibilityMode", e[e.ariaLabel = 8] = "ariaLabel", e[e.ariaRequired = 9] = "ariaRequired", e[e.autoClosingBrackets = 10] = "autoClosingBrackets", e[e.autoClosingComments = 11] = "autoClosingComments", e[e.screenReaderAnnounceInlineSuggestion = 12] = "screenReaderAnnounceInlineSuggestion", e[e.autoClosingDelete = 13] = "autoClosingDelete", e[e.autoClosingOvertype = 14] = "autoClosingOvertype", e[e.autoClosingQuotes = 15] = "autoClosingQuotes", e[e.autoIndent = 16] = "autoIndent", e[e.autoIndentOnPaste = 17] = "autoIndentOnPaste", e[e.autoIndentOnPasteWithinString = 18] = "autoIndentOnPasteWithinString", e[e.automaticLayout = 19] = "automaticLayout", e[e.autoSurround = 20] = "autoSurround", e[e.bracketPairColorization = 21] = "bracketPairColorization", e[e.guides = 22] = "guides", e[e.codeLens = 23] = "codeLens", e[e.codeLensFontFamily = 24] = "codeLensFontFamily", e[e.codeLensFontSize = 25] = "codeLensFontSize", e[e.colorDecorators = 26] = "colorDecorators", e[e.colorDecoratorsLimit = 27] = "colorDecoratorsLimit", e[e.columnSelection = 28] = "columnSelection", e[e.comments = 29] = "comments", e[e.contextmenu = 30] = "contextmenu", e[e.copyWithSyntaxHighlighting = 31] = "copyWithSyntaxHighlighting", e[e.cursorBlinking = 32] = "cursorBlinking", e[e.cursorSmoothCaretAnimation = 33] = "cursorSmoothCaretAnimation", e[e.cursorStyle = 34] = "cursorStyle", e[e.cursorSurroundingLines = 35] = "cursorSurroundingLines", e[e.cursorSurroundingLinesStyle = 36] = "cursorSurroundingLinesStyle", e[e.cursorWidth = 37] = "cursorWidth", e[e.cursorHeight = 38] = "cursorHeight", e[e.disableLayerHinting = 39] = "disableLayerHinting", e[e.disableMonospaceOptimizations = 40] = "disableMonospaceOptimizations", e[e.domReadOnly = 41] = "domReadOnly", e[e.dragAndDrop = 42] = "dragAndDrop", e[e.dropIntoEditor = 43] = "dropIntoEditor", e[e.editContext = 44] = "editContext", e[e.emptySelectionClipboard = 45] = "emptySelectionClipboard", e[e.experimentalGpuAcceleration = 46] = "experimentalGpuAcceleration", e[e.experimentalWhitespaceRendering = 47] = "experimentalWhitespaceRendering", e[e.extraEditorClassName = 48] = "extraEditorClassName", e[e.fastScrollSensitivity = 49] = "fastScrollSensitivity", e[e.find = 50] = "find", e[e.fixedOverflowWidgets = 51] = "fixedOverflowWidgets", e[e.folding = 52] = "folding", e[e.foldingStrategy = 53] = "foldingStrategy", e[e.foldingHighlight = 54] = "foldingHighlight", e[e.foldingImportsByDefault = 55] = "foldingImportsByDefault", e[e.foldingMaximumRegions = 56] = "foldingMaximumRegions", e[e.unfoldOnClickAfterEndOfLine = 57] = "unfoldOnClickAfterEndOfLine", e[e.fontFamily = 58] = "fontFamily", e[e.fontInfo = 59] = "fontInfo", e[e.fontLigatures = 60] = "fontLigatures", e[e.fontSize = 61] = "fontSize", e[e.fontWeight = 62] = "fontWeight", e[e.fontVariations = 63] = "fontVariations", e[e.formatOnPaste = 64] = "formatOnPaste", e[e.formatOnType = 65] = "formatOnType", e[e.glyphMargin = 66] = "glyphMargin", e[e.gotoLocation = 67] = "gotoLocation", e[e.hideCursorInOverviewRuler = 68] = "hideCursorInOverviewRuler", e[e.hover = 69] = "hover", e[e.inDiffEditor = 70] = "inDiffEditor", e[e.inlineSuggest = 71] = "inlineSuggest", e[e.letterSpacing = 72] = "letterSpacing", e[e.lightbulb = 73] = "lightbulb", e[e.lineDecorationsWidth = 74] = "lineDecorationsWidth", e[e.lineHeight = 75] = "lineHeight", e[e.lineNumbers = 76] = "lineNumbers", e[e.lineNumbersMinChars = 77] = "lineNumbersMinChars", e[e.linkedEditing = 78] = "linkedEditing", e[e.links = 79] = "links", e[e.markdownImages = 80] = "markdownImages", e[e.matchBrackets = 81] = "matchBrackets", e[e.minimap = 82] = "minimap", e[e.mouseStyle = 83] = "mouseStyle", e[e.mouseWheelScrollSensitivity = 84] = "mouseWheelScrollSensitivity", e[e.mouseWheelZoom = 85] = "mouseWheelZoom", e[e.multiCursorMergeOverlapping = 86] = "multiCursorMergeOverlapping", e[e.multiCursorModifier = 87] = "multiCursorModifier", e[e.mouseMiddleClickAction = 88] = "mouseMiddleClickAction", e[e.multiCursorPaste = 89] = "multiCursorPaste", e[e.multiCursorLimit = 90] = "multiCursorLimit", e[e.occurrencesHighlight = 91] = "occurrencesHighlight", e[e.occurrencesHighlightDelay = 92] = "occurrencesHighlightDelay", e[e.occurrencesHighlightFromAllProviders = 93] = "occurrencesHighlightFromAllProviders", e[e.overtypeCursorStyle = 94] = "overtypeCursorStyle", e[e.overtypeOnPaste = 95] = "overtypeOnPaste", e[e.overviewRulerBorder = 96] = "overviewRulerBorder", e[e.overviewRulerLanes = 97] = "overviewRulerLanes", e[e.padding = 98] = "padding", e[e.pasteAs = 99] = "pasteAs", e[e.parameterHints = 100] = "parameterHints", e[e.peekWidgetDefaultFocus = 101] = "peekWidgetDefaultFocus", e[e.placeholder = 102] = "placeholder", e[e.definitionLinkOpensInPeek = 103] = "definitionLinkOpensInPeek", e[e.quickSuggestions = 104] = "quickSuggestions", e[e.quickSuggestionsDelay = 105] = "quickSuggestionsDelay", e[e.readOnly = 106] = "readOnly", e[e.readOnlyMessage = 107] = "readOnlyMessage", e[e.renameOnType = 108] = "renameOnType", e[e.renderRichScreenReaderContent = 109] = "renderRichScreenReaderContent", e[e.renderControlCharacters = 110] = "renderControlCharacters", e[e.renderFinalNewline = 111] = "renderFinalNewline", e[e.renderLineHighlight = 112] = "renderLineHighlight", e[e.renderLineHighlightOnlyWhenFocus = 113] = "renderLineHighlightOnlyWhenFocus", e[e.renderValidationDecorations = 114] = "renderValidationDecorations", e[e.renderWhitespace = 115] = "renderWhitespace", e[e.revealHorizontalRightPadding = 116] = "revealHorizontalRightPadding", e[e.roundedSelection = 117] = "roundedSelection", e[e.rulers = 118] = "rulers", e[e.scrollbar = 119] = "scrollbar", e[e.scrollBeyondLastColumn = 120] = "scrollBeyondLastColumn", e[e.scrollBeyondLastLine = 121] = "scrollBeyondLastLine", e[e.scrollPredominantAxis = 122] = "scrollPredominantAxis", e[e.selectionClipboard = 123] = "selectionClipboard", e[e.selectionHighlight = 124] = "selectionHighlight", e[e.selectionHighlightMaxLength = 125] = "selectionHighlightMaxLength", e[e.selectionHighlightMultiline = 126] = "selectionHighlightMultiline", e[e.selectedTextMatchMode = 127] = "selectedTextMatchMode", e[e.selectOnLineNumbers = 128] = "selectOnLineNumbers", e[e.showFoldingControls = 129] = "showFoldingControls", e[e.showUnused = 130] = "showUnused", e[e.snippetSuggestions = 131] = "snippetSuggestions", e[e.smartSelect = 132] = "smartSelect", e[e.smoothScrolling = 133] = "smoothScrolling", e[e.stickyScroll = 134] = "stickyScroll", e[e.stickyTabStops = 135] = "stickyTabStops", e[e.stopRenderingLineAfter = 136] = "stopRenderingLineAfter", e[e.suggest = 137] = "suggest", e[e.suggestFontSize = 138] = "suggestFontSize", e[e.suggestLineHeight = 139] = "suggestLineHeight", e[e.suggestOnTriggerCharacters = 140] = "suggestOnTriggerCharacters", e[e.suggestSelection = 141] = "suggestSelection", e[e.tabCompletion = 142] = "tabCompletion", e[e.tabIndex = 143] = "tabIndex", e[e.trimWhitespaceOnDelete = 144] = "trimWhitespaceOnDelete", e[e.unicodeHighlighting = 145] = "unicodeHighlighting", e[e.unusualLineTerminators = 146] = "unusualLineTerminators", e[e.useShadowDOM = 147] = "useShadowDOM", e[e.useTabStops = 148] = "useTabStops", e[e.wordBreak = 149] = "wordBreak", e[e.wordSegmenterLocales = 150] = "wordSegmenterLocales", e[e.wordSeparators = 151] = "wordSeparators", e[e.wordWrap = 152] = "wordWrap", e[e.wordWrapBreakAfterCharacters = 153] = "wordWrapBreakAfterCharacters", e[e.wordWrapBreakBeforeCharacters = 154] = "wordWrapBreakBeforeCharacters", e[e.wordWrapColumn = 155] = "wordWrapColumn", e[e.wordWrapOverride1 = 156] = "wordWrapOverride1", e[e.wordWrapOverride2 = 157] = "wordWrapOverride2", e[e.wrappingIndent = 158] = "wrappingIndent", e[e.wrappingStrategy = 159] = "wrappingStrategy", e[e.showDeprecated = 160] = "showDeprecated", e[e.inertialScroll = 161] = "inertialScroll", e[e.inlayHints = 162] = "inlayHints", e[e.wrapOnEscapedLineFeeds = 163] = "wrapOnEscapedLineFeeds", e[e.wordWrapIndicator = 164] = "wordWrapIndicator", e[e.effectiveCursorStyle = 165] = "effectiveCursorStyle", e[e.editorClassName = 166] = "editorClassName", e[e.pixelRatio = 167] = "pixelRatio", e[e.tabFocusMode = 168] = "tabFocusMode", e[e.layoutInfo = 169] = "layoutInfo", e[e.wrappingInfo = 170] = "wrappingInfo", e[e.defaultColorDecorators = 171] = "defaultColorDecorators", e[e.colorDecoratorsActivatedOn = 172] = "colorDecoratorsActivatedOn", e[e.inlineCompletionsAccessibilityVerbose = 173] = "inlineCompletionsAccessibilityVerbose", e[e.effectiveEditContext = 174] = "effectiveEditContext", e[e.scrollOnMiddleClick = 175] = "scrollOnMiddleClick", e[e.effectiveAllowVariableFonts = 176] = "effectiveAllowVariableFonts", e[e.doubleClickSelectsBlock = 177] = "doubleClickSelectsBlock", e[e.fullwidthCharacterWidth = 178] = "fullwidthCharacterWidth", e[e.effectiveFullwidthCharacterWidth = 179] = "effectiveFullwidthCharacterWidth";
	})(li || (li = {}));
	var ui;
	(function(e) {
		e[e.TextDefined = 0] = "TextDefined", e[e.LF = 1] = "LF", e[e.CRLF = 2] = "CRLF";
	})(ui || (ui = {}));
	var ci;
	(function(e) {
		e[e.LF = 0] = "LF", e[e.CRLF = 1] = "CRLF";
	})(ci || (ci = {}));
	var hi;
	(function(e) {
		e[e.Left = 1] = "Left", e[e.Center = 2] = "Center", e[e.Right = 3] = "Right";
	})(hi || (hi = {}));
	var mi;
	(function(e) {
		e[e.Increase = 0] = "Increase", e[e.Decrease = 1] = "Decrease";
	})(mi || (mi = {}));
	var fi;
	(function(e) {
		e[e.None = 0] = "None", e[e.Indent = 1] = "Indent", e[e.IndentOutdent = 2] = "IndentOutdent", e[e.Outdent = 3] = "Outdent";
	})(fi || (fi = {}));
	var gi;
	(function(e) {
		e[e.Both = 0] = "Both", e[e.Right = 1] = "Right", e[e.Left = 2] = "Left", e[e.None = 3] = "None";
	})(gi || (gi = {}));
	var di;
	(function(e) {
		e[e.Type = 1] = "Type", e[e.Parameter = 2] = "Parameter";
	})(di || (di = {}));
	var pi;
	(function(e) {
		e[e.Accepted = 0] = "Accepted", e[e.Rejected = 1] = "Rejected", e[e.Ignored = 2] = "Ignored";
	})(pi || (pi = {}));
	var wi;
	(function(e) {
		e[e.Code = 1] = "Code", e[e.Label = 2] = "Label";
	})(wi || (wi = {}));
	var bi;
	(function(e) {
		e[e.Automatic = 0] = "Automatic", e[e.Explicit = 1] = "Explicit";
	})(bi || (bi = {}));
	var tr;
	(function(e) {
		e[e.DependsOnKbLayout = -1] = "DependsOnKbLayout", e[e.Unknown = 0] = "Unknown", e[e.Backspace = 1] = "Backspace", e[e.Tab = 2] = "Tab", e[e.Enter = 3] = "Enter", e[e.Shift = 4] = "Shift", e[e.Ctrl = 5] = "Ctrl", e[e.Alt = 6] = "Alt", e[e.PauseBreak = 7] = "PauseBreak", e[e.CapsLock = 8] = "CapsLock", e[e.Escape = 9] = "Escape", e[e.Space = 10] = "Space", e[e.PageUp = 11] = "PageUp", e[e.PageDown = 12] = "PageDown", e[e.End = 13] = "End", e[e.Home = 14] = "Home", e[e.LeftArrow = 15] = "LeftArrow", e[e.UpArrow = 16] = "UpArrow", e[e.RightArrow = 17] = "RightArrow", e[e.DownArrow = 18] = "DownArrow", e[e.Insert = 19] = "Insert", e[e.Delete = 20] = "Delete", e[e.Digit0 = 21] = "Digit0", e[e.Digit1 = 22] = "Digit1", e[e.Digit2 = 23] = "Digit2", e[e.Digit3 = 24] = "Digit3", e[e.Digit4 = 25] = "Digit4", e[e.Digit5 = 26] = "Digit5", e[e.Digit6 = 27] = "Digit6", e[e.Digit7 = 28] = "Digit7", e[e.Digit8 = 29] = "Digit8", e[e.Digit9 = 30] = "Digit9", e[e.KeyA = 31] = "KeyA", e[e.KeyB = 32] = "KeyB", e[e.KeyC = 33] = "KeyC", e[e.KeyD = 34] = "KeyD", e[e.KeyE = 35] = "KeyE", e[e.KeyF = 36] = "KeyF", e[e.KeyG = 37] = "KeyG", e[e.KeyH = 38] = "KeyH", e[e.KeyI = 39] = "KeyI", e[e.KeyJ = 40] = "KeyJ", e[e.KeyK = 41] = "KeyK", e[e.KeyL = 42] = "KeyL", e[e.KeyM = 43] = "KeyM", e[e.KeyN = 44] = "KeyN", e[e.KeyO = 45] = "KeyO", e[e.KeyP = 46] = "KeyP", e[e.KeyQ = 47] = "KeyQ", e[e.KeyR = 48] = "KeyR", e[e.KeyS = 49] = "KeyS", e[e.KeyT = 50] = "KeyT", e[e.KeyU = 51] = "KeyU", e[e.KeyV = 52] = "KeyV", e[e.KeyW = 53] = "KeyW", e[e.KeyX = 54] = "KeyX", e[e.KeyY = 55] = "KeyY", e[e.KeyZ = 56] = "KeyZ", e[e.Meta = 57] = "Meta", e[e.ContextMenu = 58] = "ContextMenu", e[e.F1 = 59] = "F1", e[e.F2 = 60] = "F2", e[e.F3 = 61] = "F3", e[e.F4 = 62] = "F4", e[e.F5 = 63] = "F5", e[e.F6 = 64] = "F6", e[e.F7 = 65] = "F7", e[e.F8 = 66] = "F8", e[e.F9 = 67] = "F9", e[e.F10 = 68] = "F10", e[e.F11 = 69] = "F11", e[e.F12 = 70] = "F12", e[e.F13 = 71] = "F13", e[e.F14 = 72] = "F14", e[e.F15 = 73] = "F15", e[e.F16 = 74] = "F16", e[e.F17 = 75] = "F17", e[e.F18 = 76] = "F18", e[e.F19 = 77] = "F19", e[e.F20 = 78] = "F20", e[e.F21 = 79] = "F21", e[e.F22 = 80] = "F22", e[e.F23 = 81] = "F23", e[e.F24 = 82] = "F24", e[e.NumLock = 83] = "NumLock", e[e.ScrollLock = 84] = "ScrollLock", e[e.Semicolon = 85] = "Semicolon", e[e.Equal = 86] = "Equal", e[e.Comma = 87] = "Comma", e[e.Minus = 88] = "Minus", e[e.Period = 89] = "Period", e[e.Slash = 90] = "Slash", e[e.Backquote = 91] = "Backquote", e[e.BracketLeft = 92] = "BracketLeft", e[e.Backslash = 93] = "Backslash", e[e.BracketRight = 94] = "BracketRight", e[e.Quote = 95] = "Quote", e[e.OEM_8 = 96] = "OEM_8", e[e.IntlBackslash = 97] = "IntlBackslash", e[e.Numpad0 = 98] = "Numpad0", e[e.Numpad1 = 99] = "Numpad1", e[e.Numpad2 = 100] = "Numpad2", e[e.Numpad3 = 101] = "Numpad3", e[e.Numpad4 = 102] = "Numpad4", e[e.Numpad5 = 103] = "Numpad5", e[e.Numpad6 = 104] = "Numpad6", e[e.Numpad7 = 105] = "Numpad7", e[e.Numpad8 = 106] = "Numpad8", e[e.Numpad9 = 107] = "Numpad9", e[e.NumpadMultiply = 108] = "NumpadMultiply", e[e.NumpadAdd = 109] = "NumpadAdd", e[e.NUMPAD_SEPARATOR = 110] = "NUMPAD_SEPARATOR", e[e.NumpadSubtract = 111] = "NumpadSubtract", e[e.NumpadDecimal = 112] = "NumpadDecimal", e[e.NumpadDivide = 113] = "NumpadDivide", e[e.KEY_IN_COMPOSITION = 114] = "KEY_IN_COMPOSITION", e[e.ABNT_C1 = 115] = "ABNT_C1", e[e.ABNT_C2 = 116] = "ABNT_C2", e[e.AudioVolumeMute = 117] = "AudioVolumeMute", e[e.AudioVolumeUp = 118] = "AudioVolumeUp", e[e.AudioVolumeDown = 119] = "AudioVolumeDown", e[e.BrowserSearch = 120] = "BrowserSearch", e[e.BrowserHome = 121] = "BrowserHome", e[e.BrowserBack = 122] = "BrowserBack", e[e.BrowserForward = 123] = "BrowserForward", e[e.MediaTrackNext = 124] = "MediaTrackNext", e[e.MediaTrackPrevious = 125] = "MediaTrackPrevious", e[e.MediaStop = 126] = "MediaStop", e[e.MediaPlayPause = 127] = "MediaPlayPause", e[e.LaunchMediaPlayer = 128] = "LaunchMediaPlayer", e[e.LaunchMail = 129] = "LaunchMail", e[e.LaunchApp2 = 130] = "LaunchApp2", e[e.Clear = 131] = "Clear", e[e.MAX_VALUE = 132] = "MAX_VALUE";
	})(tr || (tr = {}));
	var nr;
	(function(e) {
		e[e.Hint = 1] = "Hint", e[e.Info = 2] = "Info", e[e.Warning = 4] = "Warning", e[e.Error = 8] = "Error";
	})(nr || (nr = {}));
	var rr;
	(function(e) {
		e[e.Unnecessary = 1] = "Unnecessary", e[e.Deprecated = 2] = "Deprecated";
	})(rr || (rr = {}));
	var vi;
	(function(e) {
		e[e.Inline = 1] = "Inline", e[e.Gutter = 2] = "Gutter";
	})(vi || (vi = {}));
	var yi;
	(function(e) {
		e[e.Normal = 1] = "Normal", e[e.Underlined = 2] = "Underlined";
	})(yi || (yi = {}));
	var Li;
	(function(e) {
		e[e.UNKNOWN = 0] = "UNKNOWN", e[e.TEXTAREA = 1] = "TEXTAREA", e[e.GUTTER_GLYPH_MARGIN = 2] = "GUTTER_GLYPH_MARGIN", e[e.GUTTER_LINE_NUMBERS = 3] = "GUTTER_LINE_NUMBERS", e[e.GUTTER_LINE_DECORATIONS = 4] = "GUTTER_LINE_DECORATIONS", e[e.GUTTER_VIEW_ZONE = 5] = "GUTTER_VIEW_ZONE", e[e.CONTENT_TEXT = 6] = "CONTENT_TEXT", e[e.CONTENT_EMPTY = 7] = "CONTENT_EMPTY", e[e.CONTENT_VIEW_ZONE = 8] = "CONTENT_VIEW_ZONE", e[e.CONTENT_WIDGET = 9] = "CONTENT_WIDGET", e[e.OVERVIEW_RULER = 10] = "OVERVIEW_RULER", e[e.SCROLLBAR = 11] = "SCROLLBAR", e[e.OVERLAY_WIDGET = 12] = "OVERLAY_WIDGET", e[e.OUTSIDE_EDITOR = 13] = "OUTSIDE_EDITOR";
	})(Li || (Li = {}));
	var _i;
	(function(e) {
		e[e.AIGenerated = 1] = "AIGenerated";
	})(_i || (_i = {}));
	var Ni;
	(function(e) {
		e[e.Invoke = 0] = "Invoke", e[e.Automatic = 1] = "Automatic";
	})(Ni || (Ni = {}));
	var Ri;
	(function(e) {
		e[e.TOP_RIGHT_CORNER = 0] = "TOP_RIGHT_CORNER", e[e.BOTTOM_RIGHT_CORNER = 1] = "BOTTOM_RIGHT_CORNER", e[e.TOP_CENTER = 2] = "TOP_CENTER";
	})(Ri || (Ri = {}));
	var Si;
	(function(e) {
		e[e.Left = 1] = "Left", e[e.Center = 2] = "Center", e[e.Right = 4] = "Right", e[e.Full = 7] = "Full";
	})(Si || (Si = {}));
	var xi;
	(function(e) {
		e[e.Word = 0] = "Word", e[e.Line = 1] = "Line", e[e.Suggest = 2] = "Suggest";
	})(xi || (xi = {}));
	var Ei;
	(function(e) {
		e[e.Left = 0] = "Left", e[e.Right = 1] = "Right", e[e.None = 2] = "None", e[e.LeftOfInjectedText = 3] = "LeftOfInjectedText", e[e.RightOfInjectedText = 4] = "RightOfInjectedText";
	})(Ei || (Ei = {}));
	var Ci;
	(function(e) {
		e[e.Off = 0] = "Off", e[e.On = 1] = "On", e[e.Relative = 2] = "Relative", e[e.Interval = 3] = "Interval", e[e.Custom = 4] = "Custom";
	})(Ci || (Ci = {}));
	var Ai;
	(function(e) {
		e[e.None = 0] = "None", e[e.Text = 1] = "Text", e[e.Blocks = 2] = "Blocks";
	})(Ai || (Ai = {}));
	var Mi;
	(function(e) {
		e[e.Smooth = 0] = "Smooth", e[e.Immediate = 1] = "Immediate";
	})(Mi || (Mi = {}));
	var ki;
	(function(e) {
		e[e.Auto = 1] = "Auto", e[e.Hidden = 2] = "Hidden", e[e.Visible = 3] = "Visible";
	})(ki || (ki = {}));
	var sr;
	(function(e) {
		e[e.LTR = 0] = "LTR", e[e.RTL = 1] = "RTL";
	})(sr || (sr = {}));
	var Ti;
	(function(e) {
		e.Off = "off", e.OnCode = "onCode", e.On = "on";
	})(Ti || (Ti = {}));
	var Pi;
	(function(e) {
		e[e.Invoke = 1] = "Invoke", e[e.TriggerCharacter = 2] = "TriggerCharacter", e[e.ContentChange = 3] = "ContentChange";
	})(Pi || (Pi = {}));
	var Di;
	(function(e) {
		e[e.File = 0] = "File", e[e.Module = 1] = "Module", e[e.Namespace = 2] = "Namespace", e[e.Package = 3] = "Package", e[e.Class = 4] = "Class", e[e.Method = 5] = "Method", e[e.Property = 6] = "Property", e[e.Field = 7] = "Field", e[e.Constructor = 8] = "Constructor", e[e.Enum = 9] = "Enum", e[e.Interface = 10] = "Interface", e[e.Function = 11] = "Function", e[e.Variable = 12] = "Variable", e[e.Constant = 13] = "Constant", e[e.String = 14] = "String", e[e.Number = 15] = "Number", e[e.Boolean = 16] = "Boolean", e[e.Array = 17] = "Array", e[e.Object = 18] = "Object", e[e.Key = 19] = "Key", e[e.Null = 20] = "Null", e[e.EnumMember = 21] = "EnumMember", e[e.Struct = 22] = "Struct", e[e.Event = 23] = "Event", e[e.Operator = 24] = "Operator", e[e.TypeParameter = 25] = "TypeParameter";
	})(Di || (Di = {}));
	var Ii;
	(function(e) {
		e[e.Deprecated = 1] = "Deprecated";
	})(Ii || (Ii = {}));
	var Fi;
	(function(e) {
		e[e.LTR = 0] = "LTR", e[e.RTL = 1] = "RTL";
	})(Fi || (Fi = {}));
	var qi;
	(function(e) {
		e[e.Hidden = 0] = "Hidden", e[e.Blink = 1] = "Blink", e[e.Smooth = 2] = "Smooth", e[e.Phase = 3] = "Phase", e[e.Expand = 4] = "Expand", e[e.Solid = 5] = "Solid";
	})(qi || (qi = {}));
	var Bi;
	(function(e) {
		e[e.Line = 1] = "Line", e[e.Block = 2] = "Block", e[e.Underline = 3] = "Underline", e[e.LineThin = 4] = "LineThin", e[e.BlockOutline = 5] = "BlockOutline", e[e.UnderlineThin = 6] = "UnderlineThin";
	})(Bi || (Bi = {}));
	var Vi;
	(function(e) {
		e[e.AlwaysGrowsWhenTypingAtEdges = 0] = "AlwaysGrowsWhenTypingAtEdges", e[e.NeverGrowsWhenTypingAtEdges = 1] = "NeverGrowsWhenTypingAtEdges", e[e.GrowsOnlyWhenTypingBefore = 2] = "GrowsOnlyWhenTypingBefore", e[e.GrowsOnlyWhenTypingAfter = 3] = "GrowsOnlyWhenTypingAfter";
	})(Vi || (Vi = {}));
	var $i;
	(function(e) {
		e[e.None = 0] = "None", e[e.Same = 1] = "Same", e[e.Indent = 2] = "Indent", e[e.DeepIndent = 3] = "DeepIndent";
	})($i || ($i = {}));
	var kt, Wi = class {
		static chord(e, t) {
			return Wo(e, t);
		}
	};
	kt = Wi, kt.CtrlCmd = 2048, kt.Shift = 1024, kt.Alt = 512, kt.WinCtrl = 256;
	function hl() {
		return {
			editor: void 0,
			languages: void 0,
			CancellationTokenSource: Ss,
			Emitter: ve,
			KeyCode: tr,
			KeyMod: Wi,
			Position: z,
			Range: B,
			Selection: sl,
			SelectionDirection: sr,
			MarkerSeverity: nr,
			MarkerTag: rr,
			Uri: Zn,
			Token: ul
		};
	}
	var Ui;
	let Hi;
	var zi, ji, ml = class {
		constructor(e, t) {
			this.uri = e, this.value = t;
		}
	};
	function fl(e) {
		return Array.isArray(e);
	}
	Hi = (zi = Symbol.toStringTag, Symbol.iterator);
	Ui = class _n {
		constructor(t, n) {
			if (this[zi] = "ResourceMap", t instanceof _n) if (this.toKey = n ?? t.toKey, this.toKey === t.toKey) this.map = new Map(t.map);
			else {
				this.map = /* @__PURE__ */ new Map();
				for (const r of t.map.values()) this.set(r.uri, r.value);
			}
			else if (fl(t)) {
				this.map = /* @__PURE__ */ new Map(), this.toKey = n ?? _n.defaultToKey;
				for (const [r, s] of t) this.set(r, s);
			} else this.map = /* @__PURE__ */ new Map(), this.toKey = t ?? _n.defaultToKey;
		}
		set(t, n) {
			return this.map.set(this.toKey(t), new ml(t, n)), this;
		}
		get(t) {
			return this.map.get(this.toKey(t))?.value;
		}
		has(t) {
			return this.map.has(this.toKey(t));
		}
		get size() {
			return this.map.size;
		}
		clear() {
			this.map.clear();
		}
		delete(t) {
			return this.map.delete(this.toKey(t));
		}
		forEach(t, n) {
			typeof n < "u" && (t = t.bind(n));
			for (const [r, s] of this.map) t(s.value, s.uri, this);
		}
		*values() {
			for (const t of this.map.values()) yield t.value;
		}
		*keys() {
			for (const t of this.map.values()) yield t.uri;
		}
		*entries() {
			for (const t of this.map.values()) yield [t.uri, t.value];
		}
		*[Hi]() {
			for (const [, t] of this.map) yield [t.uri, t.value];
		}
	}, Ui.defaultToKey = (e) => e.toString();
	var gl = class {
		constructor() {
			this[ji] = "LinkedMap", this._map = /* @__PURE__ */ new Map(), this._head = void 0, this._tail = void 0, this._size = 0, this._state = 0;
		}
		clear() {
			this._map.clear(), this._head = void 0, this._tail = void 0, this._size = 0, this._state++;
		}
		isEmpty() {
			return !this._head && !this._tail;
		}
		get size() {
			return this._size;
		}
		get first() {
			return this._head?.value;
		}
		get last() {
			return this._tail?.value;
		}
		has(e) {
			return this._map.has(e);
		}
		get(e, t = 0) {
			const n = this._map.get(e);
			if (n) return t !== 0 && this.touch(n, t), n.value;
		}
		set(e, t, n = 0) {
			let r = this._map.get(e);
			if (r) r.value = t, n !== 0 && this.touch(r, n);
			else {
				switch (r = {
					key: e,
					value: t,
					next: void 0,
					previous: void 0
				}, n) {
					case 0:
						this.addItemLast(r);
						break;
					case 1:
						this.addItemFirst(r);
						break;
					case 2:
						this.addItemLast(r);
						break;
					default:
						this.addItemLast(r);
						break;
				}
				this._map.set(e, r), this._size++;
			}
			return this;
		}
		delete(e) {
			return !!this.remove(e);
		}
		remove(e) {
			const t = this._map.get(e);
			if (t) return this._map.delete(e), this.removeItem(t), this._size--, t.value;
		}
		shift() {
			if (!this._head && !this._tail) return;
			if (!this._head || !this._tail) throw new Error("Invalid list");
			const e = this._head;
			return this._map.delete(e.key), this.removeItem(e), this._size--, e.value;
		}
		forEach(e, t) {
			const n = this._state;
			let r = this._head;
			for (; r;) {
				if (t ? e.bind(t)(r.value, r.key, this) : e(r.value, r.key, this), this._state !== n) throw new Error("LinkedMap got modified during iteration.");
				r = r.next;
			}
		}
		keys() {
			const e = this, t = this._state;
			let n = this._head;
			const r = {
				[Symbol.iterator]() {
					return r;
				},
				[Symbol.dispose]() {},
				next() {
					if (e._state !== t) throw new Error("LinkedMap got modified during iteration.");
					if (n) {
						const s = {
							value: n.key,
							done: !1
						};
						return n = n.next, s;
					} else return {
						value: void 0,
						done: !0
					};
				}
			};
			return r;
		}
		values() {
			const e = this, t = this._state;
			let n = this._head;
			const r = {
				[Symbol.iterator]() {
					return r;
				},
				[Symbol.dispose]() {},
				next() {
					if (e._state !== t) throw new Error("LinkedMap got modified during iteration.");
					if (n) {
						const s = {
							value: n.value,
							done: !1
						};
						return n = n.next, s;
					} else return {
						value: void 0,
						done: !0
					};
				}
			};
			return r;
		}
		entries() {
			const e = this, t = this._state;
			let n = this._head;
			const r = {
				[Symbol.iterator]() {
					return r;
				},
				[Symbol.dispose]() {},
				next() {
					if (e._state !== t) throw new Error("LinkedMap got modified during iteration.");
					if (n) {
						const s = {
							value: [n.key, n.value],
							done: !1
						};
						return n = n.next, s;
					} else return {
						value: void 0,
						done: !0
					};
				}
			};
			return r;
		}
		[(ji = Symbol.toStringTag, Symbol.iterator)]() {
			return this.entries();
		}
		trimOld(e) {
			if (e >= this.size) return;
			if (e === 0) {
				this.clear();
				return;
			}
			let t = this._head, n = this.size;
			for (; t && n > e;) this._map.delete(t.key), t = t.next, n--;
			this._head = t, this._size = n, t && (t.previous = void 0), this._state++;
		}
		trimNew(e) {
			if (e >= this.size) return;
			if (e === 0) {
				this.clear();
				return;
			}
			let t = this._tail, n = this.size;
			for (; t && n > e;) this._map.delete(t.key), t = t.previous, n--;
			this._tail = t, this._size = n, t && (t.next = void 0), this._state++;
		}
		addItemFirst(e) {
			if (!this._head && !this._tail) this._tail = e;
			else if (this._head) e.next = this._head, this._head.previous = e;
			else throw new Error("Invalid list");
			this._head = e, this._state++;
		}
		addItemLast(e) {
			if (!this._head && !this._tail) this._head = e;
			else if (this._tail) e.previous = this._tail, this._tail.next = e;
			else throw new Error("Invalid list");
			this._tail = e, this._state++;
		}
		removeItem(e) {
			if (e === this._head && e === this._tail) this._head = void 0, this._tail = void 0;
			else if (e === this._head) {
				if (!e.next) throw new Error("Invalid list");
				e.next.previous = void 0, this._head = e.next;
			} else if (e === this._tail) {
				if (!e.previous) throw new Error("Invalid list");
				e.previous.next = void 0, this._tail = e.previous;
			} else {
				const t = e.next, n = e.previous;
				if (!t || !n) throw new Error("Invalid list");
				t.previous = n, n.next = t;
			}
			e.next = void 0, e.previous = void 0, this._state++;
		}
		touch(e, t) {
			if (!this._head || !this._tail) throw new Error("Invalid list");
			if (!(t !== 1 && t !== 2)) {
				if (t === 1) {
					if (e === this._head) return;
					const n = e.next, r = e.previous;
					e === this._tail ? (r.next = void 0, this._tail = r) : (n.previous = r, r.next = n), e.previous = void 0, e.next = this._head, this._head.previous = e, this._head = e, this._state++;
				} else if (t === 2) {
					if (e === this._tail) return;
					const n = e.next, r = e.previous;
					e === this._head ? (n.previous = void 0, this._head = n) : (n.previous = r, r.next = n), e.next = void 0, e.previous = this._tail, this._tail.next = e, this._tail = e, this._state++;
				}
			}
		}
		toJSON() {
			const e = [];
			return this.forEach((t, n) => {
				e.push([n, t]);
			}), e;
		}
		fromJSON(e) {
			this.clear();
			for (const [t, n] of e) this.set(t, n);
		}
	}, dl = class extends gl {
		constructor(e, t = 1) {
			super(), this._limit = e, this._ratio = Math.min(Math.max(0, t), 1);
		}
		get limit() {
			return this._limit;
		}
		set limit(e) {
			this._limit = e, this.checkTrim();
		}
		get(e, t = 2) {
			return super.get(e, t);
		}
		peek(e) {
			return super.get(e, 0);
		}
		set(e, t) {
			return super.set(e, t, 2), this;
		}
		checkTrim() {
			this.size > this._limit && this.trim(Math.round(this._limit * this._ratio));
		}
	}, pl = class extends dl {
		constructor(e, t = 1) {
			super(e, t);
		}
		trim(e) {
			this.trimOld(e);
		}
		set(e, t) {
			return super.set(e, t), this.checkTrim(), this;
		}
	}, wl = class {
		constructor() {
			this.map = /* @__PURE__ */ new Map();
		}
		add(e, t) {
			let n = this.map.get(e);
			n || (n = /* @__PURE__ */ new Set(), this.map.set(e, n)), n.add(t);
		}
		delete(e, t) {
			const n = this.map.get(e);
			n && (n.delete(t), n.size === 0 && this.map.delete(e));
		}
		forEach(e, t) {
			const n = this.map.get(e);
			n && n.forEach(t);
		}
	};
	new pl(10);
	var Gi;
	(function(e) {
		e[e.Left = 1] = "Left", e[e.Center = 2] = "Center", e[e.Right = 4] = "Right", e[e.Full = 7] = "Full";
	})(Gi || (Gi = {}));
	var Xi;
	(function(e) {
		e[e.Left = 1] = "Left", e[e.Center = 2] = "Center", e[e.Right = 3] = "Right";
	})(Xi || (Xi = {}));
	var Qi;
	(function(e) {
		e[e.LTR = 0] = "LTR", e[e.RTL = 1] = "RTL";
	})(Qi || (Qi = {}));
	var Yi;
	(function(e) {
		e[e.Both = 0] = "Both", e[e.Right = 1] = "Right", e[e.Left = 2] = "Left", e[e.None = 3] = "None";
	})(Yi || (Yi = {}));
	function bl(e) {
		if (!e || e.length === 0) return !1;
		for (let t = 0, n = e.length; t < n; t++) {
			const r = e.charCodeAt(t);
			if (r === 10) return !0;
			if (r === 92) {
				if (t++, t >= n) break;
				const s = e.charCodeAt(t);
				if (s === 110 || s === 114 || s === 87) return !0;
			}
		}
		return !1;
	}
	function vl(e, t, n, r, s) {
		if (r === 0) return !0;
		const i = t.charCodeAt(r - 1);
		if (e.get(i) !== 0 || i === 13 || i === 10) return !0;
		if (s > 0) {
			const o = t.charCodeAt(r);
			if (e.get(o) !== 0) return !0;
		}
		return !1;
	}
	function yl(e, t, n, r, s) {
		if (r + s === n) return !0;
		const i = t.charCodeAt(r + s);
		if (e.get(i) !== 0 || i === 13 || i === 10) return !0;
		if (s > 0) {
			const o = t.charCodeAt(r + s - 1);
			if (e.get(o) !== 0) return !0;
		}
		return !1;
	}
	function Ll(e, t, n, r, s) {
		return vl(e, t, n, r, s) && yl(e, t, n, r, s);
	}
	var _l = class {
		constructor(e, t) {
			this._wordSeparators = e, this._searchRegex = t, this._prevMatchStartIndex = -1, this._prevMatchLength = 0;
		}
		reset(e) {
			this._searchRegex.lastIndex = e, this._prevMatchStartIndex = -1, this._prevMatchLength = 0;
		}
		next(e) {
			const t = e.length;
			let n;
			do {
				if (this._prevMatchStartIndex + this._prevMatchLength === t || (n = this._searchRegex.exec(e), !n)) return null;
				const r = n.index, s = n[0].length;
				if (r === this._prevMatchStartIndex && s === this._prevMatchLength) {
					if (s === 0) {
						mo(e, t, this._searchRegex.lastIndex) > 65535 ? this._searchRegex.lastIndex += 2 : this._searchRegex.lastIndex += 1;
						continue;
					}
					return null;
				}
				if (this._prevMatchStartIndex = r, this._prevMatchLength = s, !this._wordSeparators || Ll(this._wordSeparators, e, t, r, s)) return n;
			} while (n);
			return null;
		}
	};
	const Nl = "`~!@#$%^&*()-=+[{]}\\|;:'\",.<>/?";
	function Rl(e = "") {
		let t = "(-?\\d*\\.\\d\\w*)|([^";
		for (const n of Nl) e.indexOf(n) >= 0 || (t += "\\" + n);
		return t += "\\s]+)", new RegExp(t, "g");
	}
	const Ji = Rl();
	function Zi(e) {
		let t = Ji;
		if (e && e instanceof RegExp) if (e.global) t = e;
		else {
			let n = "g";
			e.ignoreCase && (n += "i"), e.multiline && (n += "m"), e.unicode && (n += "u"), t = new RegExp(e.source, n);
		}
		return t.lastIndex = 0, t;
	}
	const Ki = new Fa();
	Ki.unshift({
		maxLen: 1e3,
		windowSize: 15,
		timeBudget: 150
	});
	function ar(e, t, n, r, s) {
		if (t = Zi(t), s || (s = Jt.first(Ki)), n.length > s.maxLen) {
			let c = e - s.maxLen / 2;
			return c < 0 ? c = 0 : r += c, n = n.substring(c, e + s.maxLen / 2), ar(e, t, n, r, s);
		}
		const i = Date.now(), o = e - 1 - r;
		let l = -1, u = null;
		for (let c = 1; !(Date.now() - i >= s.timeBudget); c++) {
			const h = o - s.windowSize * c;
			t.lastIndex = Math.max(0, h);
			const m = Sl(t, n, o, l);
			if (!m && u || (u = m, h <= 0)) break;
			l = h;
		}
		if (u) {
			const c = {
				word: u[0],
				startColumn: r + 1 + u.index,
				endColumn: r + 1 + u.index + u[0].length
			};
			return t.lastIndex = 0, c;
		}
		return null;
	}
	function Sl(e, t, n, r) {
		let s;
		for (; s = e.exec(t);) {
			const i = s.index || 0;
			if (i <= n && e.lastIndex >= n) return s;
			if (r > 0 && i > r) return null;
		}
		return null;
	}
	var xl = class {
		static computeUnicodeHighlights(e, t, n) {
			const r = n ? n.startLineNumber : 1, s = n ? n.endLineNumber : e.getLineCount(), i = new e1(t), o = i.getCandidateCodePoints();
			let l;
			o === "allNonBasicAscii" ? l = /* @__PURE__ */ new RegExp("[^\\t\\n\\r\\x20-\\x7E]", "g") : l = new RegExp(`${El(Array.from(o))}`, "g");
			const u = new _l(null, l), c = [];
			let h = !1, m, g = 0, f = 0, d = 0;
			e: for (let p = r, y = s; p <= y; p++) {
				const v = e.getLineContent(p), L = v.length;
				u.reset(0);
				do
					if (m = u.next(v), m) {
						let b = m.index, x = m.index + m[0].length;
						b > 0 && xe(v.charCodeAt(b - 1)) && b--, x + 1 < L && xe(v.charCodeAt(x - 1)) && x++;
						const N = v.substring(b, x);
						let R = ar(b + 1, Ji, v, 0);
						R && R.endColumn <= b + 1 && (R = null);
						const _ = i.shouldHighlightNonBasicASCII(N, R ? R.word : null);
						if (_ !== 0) {
							if (_ === 3 ? g++ : _ === 2 ? f++ : _ === 1 ? d++ : Ma(), c.length >= 1e3) {
								h = !0;
								break e;
							}
							c.push(new B(p, b + 1, p, x + 1));
						}
					}
				while (m);
			}
			return {
				ranges: c,
				hasMore: h,
				ambiguousCharacterCount: g,
				invisibleCharacterCount: f,
				nonBasicAsciiCharacterCount: d
			};
		}
		static computeUnicodeHighlightReason(e, t) {
			const n = new e1(t);
			switch (n.shouldHighlightNonBasicASCII(e, null)) {
				case 0: return null;
				case 2: return { kind: 1 };
				case 3: {
					const r = e.codePointAt(0), s = n.ambiguousCharacters.getPrimaryConfusable(r), i = nn.getLocales().filter((o) => !nn.getInstance(/* @__PURE__ */ new Set([...t.allowedLocales, o])).isAmbiguous(r));
					return {
						kind: 0,
						confusableWith: String.fromCodePoint(s),
						notAmbiguousInLocales: i
					};
				}
				case 1: return { kind: 2 };
			}
		}
	};
	function El(e, t) {
		return `[${oo(e.map((n) => String.fromCodePoint(n)).join(""))}]`;
	}
	var e1 = class {
		constructor(e) {
			this.options = e, this.allowedCodePoints = new Set(e.allowedCodePoints), this.ambiguousCharacters = nn.getInstance(new Set(e.allowedLocales));
		}
		getCandidateCodePoints() {
			if (this.options.nonBasicASCII) return "allNonBasicAscii";
			const e = /* @__PURE__ */ new Set();
			if (this.options.invisibleCharacters) for (const t of rn.codePoints) t1(String.fromCodePoint(t)) || e.add(t);
			if (this.options.ambiguousCharacters) for (const t of this.ambiguousCharacters.getConfusableCodePoints()) e.add(t);
			for (const t of this.allowedCodePoints) e.delete(t);
			return e;
		}
		shouldHighlightNonBasicASCII(e, t) {
			const n = e.codePointAt(0);
			if (this.allowedCodePoints.has(n)) return 0;
			if (this.options.nonBasicASCII) return 1;
			let r = !1, s = !1;
			if (t) for (const i of t) {
				const o = i.codePointAt(0), l = go(i);
				r = r || l, !l && !this.ambiguousCharacters.isAmbiguous(o) && !rn.isInvisibleCharacter(o) && (s = !0);
			}
			return !r && s ? 0 : this.options.invisibleCharacters && !t1(e) && rn.isInvisibleCharacter(n) ? 2 : this.options.ambiguousCharacters && this.ambiguousCharacters.isAmbiguous(n) ? 3 : 0;
		}
	};
	function t1(e) {
		return e === " " || e === `
` || e === "	";
	}
	var Tt = class {
		constructor(e, t, n) {
			this.changes = e, this.moves = t, this.hitTimeout = n;
		}
	}, n1 = class {
		constructor(e, t) {
			this.lineRangeMapping = e, this.changes = t;
		}
	}, or;
	function Cl(e, t, n = (r, s) => r === s) {
		if (e === t) return !0;
		if (!e || !t || e.length !== t.length) return !1;
		for (let r = 0, s = e.length; r < s; r++) if (!n(e[r], t[r])) return !1;
		return !0;
	}
	function* Al(e, t) {
		let n, r;
		for (const s of e) r !== void 0 && t(r, s) ? n.push(s) : (n && (yield n), n = [s]), r = s;
		n && (yield n);
	}
	function Ml(e, t) {
		for (let n = 0; n <= e.length; n++) t(n === 0 ? void 0 : e[n - 1], n === e.length ? void 0 : e[n]);
	}
	function kl(e, t) {
		for (let n = 0; n < e.length; n++) t(n === 0 ? void 0 : e[n - 1], e[n], n + 1 === e.length ? void 0 : e[n + 1]);
	}
	function Tl(e, t) {
		for (const n of t) e.push(n);
	}
	var lr;
	(function(e) {
		function t(i) {
			return i < 0;
		}
		e.isLessThan = t;
		function n(i) {
			return i <= 0;
		}
		e.isLessThanOrEqual = n;
		function r(i) {
			return i > 0;
		}
		e.isGreaterThan = r;
		function s(i) {
			return i === 0;
		}
		e.isNeitherLessOrGreaterThan = s, e.greaterThan = 1, e.lessThan = -1, e.neitherLessOrGreaterThan = 0;
	})(lr || (lr = {}));
	function at(e, t) {
		return (n, r) => t(e(n), e(r));
	}
	const Pt = (e, t) => e - t;
	function Pl(e) {
		return (t, n) => -e(t, n);
	}
	or = class $r {
		constructor(t) {
			this.iterate = t;
		}
		toArray() {
			const t = [];
			return this.iterate((n) => (t.push(n), !0)), t;
		}
		filter(t) {
			return new $r((n) => this.iterate((r) => t(r) ? n(r) : !0));
		}
		map(t) {
			return new $r((n) => this.iterate((r) => n(t(r))));
		}
		findLast(t) {
			let n;
			return this.iterate((r) => (t(r) && (n = r), !0)), n;
		}
		findLastMaxBy(t) {
			let n, r = !0;
			return this.iterate((s) => ((r || lr.isGreaterThan(t(s, n))) && (r = !1, n = s), !0)), n;
		}
	}, or.empty = new or((e) => {});
	var V = class fe {
		static fromTo(t, n) {
			return new fe(t, n);
		}
		static addRange(t, n) {
			let r = 0;
			for (; r < n.length && n[r].endExclusive < t.start;) r++;
			let s = r;
			for (; s < n.length && n[s].start <= t.endExclusive;) s++;
			if (r === s) n.splice(r, 0, t);
			else {
				const i = Math.min(t.start, n[r].start), o = Math.max(t.endExclusive, n[s - 1].endExclusive);
				n.splice(r, s - r, new fe(i, o));
			}
		}
		static tryCreate(t, n) {
			if (!(t > n)) return new fe(t, n);
		}
		static ofLength(t) {
			return new fe(0, t);
		}
		static ofStartAndLength(t, n) {
			return new fe(t, t + n);
		}
		static emptyAt(t) {
			return new fe(t, t);
		}
		constructor(t, n) {
			if (this.start = t, this.endExclusive = n, t > n) throw new K(`Invalid range: ${this.toString()}`);
		}
		get isEmpty() {
			return this.start === this.endExclusive;
		}
		delta(t) {
			return new fe(this.start + t, this.endExclusive + t);
		}
		deltaStart(t) {
			return new fe(this.start + t, this.endExclusive);
		}
		deltaEnd(t) {
			return new fe(this.start, this.endExclusive + t);
		}
		get length() {
			return this.endExclusive - this.start;
		}
		toString() {
			return `[${this.start}, ${this.endExclusive})`;
		}
		equals(t) {
			return this.start === t.start && this.endExclusive === t.endExclusive;
		}
		containsRange(t) {
			return this.start <= t.start && t.endExclusive <= this.endExclusive;
		}
		contains(t) {
			return this.start <= t && t < this.endExclusive;
		}
		join(t) {
			return new fe(Math.min(this.start, t.start), Math.max(this.endExclusive, t.endExclusive));
		}
		intersect(t) {
			const n = Math.max(this.start, t.start), r = Math.min(this.endExclusive, t.endExclusive);
			if (n <= r) return new fe(n, r);
		}
		intersectionLength(t) {
			const n = Math.max(this.start, t.start), r = Math.min(this.endExclusive, t.endExclusive);
			return Math.max(0, r - n);
		}
		intersects(t) {
			return Math.max(this.start, t.start) < Math.min(this.endExclusive, t.endExclusive);
		}
		intersectsOrTouches(t) {
			return Math.max(this.start, t.start) <= Math.min(this.endExclusive, t.endExclusive);
		}
		isBefore(t) {
			return this.endExclusive <= t.start;
		}
		isAfter(t) {
			return this.start >= t.endExclusive;
		}
		slice(t) {
			return t.slice(this.start, this.endExclusive);
		}
		substring(t) {
			return t.substring(this.start, this.endExclusive);
		}
		clip(t) {
			if (this.isEmpty) throw new K(`Invalid clipping range: ${this.toString()}`);
			return Math.max(this.start, Math.min(this.endExclusive - 1, t));
		}
		clipCyclic(t) {
			if (this.isEmpty) throw new K(`Invalid clipping range: ${this.toString()}`);
			return t < this.start ? this.endExclusive - (this.start - t) % this.length : t >= this.endExclusive ? this.start + (t - this.start) % this.length : t;
		}
		forEach(t) {
			for (let n = this.start; n < this.endExclusive; n++) t(n);
		}
		joinRightTouching(t) {
			if (this.endExclusive !== t.start) throw new K(`Invalid join: ${this.toString()} and ${t.toString()}`);
			return new fe(this.start, t.endExclusive);
		}
		withMargin(t, n) {
			return n === void 0 && (n = t), new fe(this.start - t, this.endExclusive + n);
		}
	}, r1;
	function ot(e, t) {
		const n = lt(e, t);
		return n === -1 ? void 0 : e[n];
	}
	function lt(e, t, n = 0, r = e.length) {
		let s = n, i = r;
		for (; s < i;) {
			const o = Math.floor((s + i) / 2);
			t(e[o]) ? s = o + 1 : i = o;
		}
		return s - 1;
	}
	function Il(e, t) {
		const n = ur(e, t);
		return n === e.length ? void 0 : e[n];
	}
	function ur(e, t, n = 0, r = e.length) {
		let s = n, i = r;
		for (; s < i;) {
			const o = Math.floor((s + i) / 2);
			t(e[o]) ? i = o : s = o + 1;
		}
		return s;
	}
	var cr = class ba {
		constructor(t) {
			this._array = t, this._findLastMonotonousLastIdx = 0;
		}
		findLastMonotonous(t) {
			if (ba.assertInvariants) {
				if (this._prevFindLastPredicate) {
					for (const r of this._array) if (this._prevFindLastPredicate(r) && !t(r)) throw new Error("MonotonousArray: current predicate must be weaker than (or equal to) the previous predicate.");
				}
				this._prevFindLastPredicate = t;
			}
			const n = lt(this._array, t, this._findLastMonotonousLastIdx);
			return this._findLastMonotonousLastIdx = n + 1, n === -1 ? void 0 : this._array[n];
		}
	};
	r1 = cr, r1.assertInvariants = !1;
	var s1, O = class Le {
		static ofLength(t, n) {
			return new Le(t, t + n);
		}
		static fromRange(t) {
			return new Le(t.startLineNumber, t.endLineNumber);
		}
		static fromRangeInclusive(t) {
			return new Le(t.startLineNumber, t.endLineNumber + 1);
		}
		static joinMany(t) {
			if (t.length === 0) return [];
			let n = new un(t[0].slice());
			for (let r = 1; r < t.length; r++) n = n.getUnion(new un(t[r].slice()));
			return n.ranges;
		}
		static join(t) {
			if (t.length === 0) throw new K("lineRanges cannot be empty");
			let n = t[0].startLineNumber, r = t[0].endLineNumberExclusive;
			for (let s = 1; s < t.length; s++) n = Math.min(n, t[s].startLineNumber), r = Math.max(r, t[s].endLineNumberExclusive);
			return new Le(n, r);
		}
		static deserialize(t) {
			return new Le(t[0], t[1]);
		}
		constructor(t, n) {
			if (t > n) throw new K(`startLineNumber ${t} cannot be after endLineNumberExclusive ${n}`);
			this.startLineNumber = t, this.endLineNumberExclusive = n;
		}
		contains(t) {
			return this.startLineNumber <= t && t < this.endLineNumberExclusive;
		}
		get isEmpty() {
			return this.startLineNumber === this.endLineNumberExclusive;
		}
		delta(t) {
			return new Le(this.startLineNumber + t, this.endLineNumberExclusive + t);
		}
		deltaLength(t) {
			return new Le(this.startLineNumber, this.endLineNumberExclusive + t);
		}
		get length() {
			return this.endLineNumberExclusive - this.startLineNumber;
		}
		join(t) {
			return new Le(Math.min(this.startLineNumber, t.startLineNumber), Math.max(this.endLineNumberExclusive, t.endLineNumberExclusive));
		}
		toString() {
			return `[${this.startLineNumber},${this.endLineNumberExclusive})`;
		}
		intersect(t) {
			const n = Math.max(this.startLineNumber, t.startLineNumber), r = Math.min(this.endLineNumberExclusive, t.endLineNumberExclusive);
			if (n <= r) return new Le(n, r);
		}
		intersectsStrict(t) {
			return this.startLineNumber < t.endLineNumberExclusive && t.startLineNumber < this.endLineNumberExclusive;
		}
		intersectsOrTouches(t) {
			return this.startLineNumber <= t.endLineNumberExclusive && t.startLineNumber <= this.endLineNumberExclusive;
		}
		equals(t) {
			return this.startLineNumber === t.startLineNumber && this.endLineNumberExclusive === t.endLineNumberExclusive;
		}
		toInclusiveRange() {
			return this.isEmpty ? null : new B(this.startLineNumber, 1, this.endLineNumberExclusive - 1, Number.MAX_SAFE_INTEGER);
		}
		toExclusiveRange() {
			return new B(this.startLineNumber, 1, this.endLineNumberExclusive, 1);
		}
		mapToLineArray(t) {
			const n = [];
			for (let r = this.startLineNumber; r < this.endLineNumberExclusive; r++) n.push(t(r));
			return n;
		}
		forEach(t) {
			for (let n = this.startLineNumber; n < this.endLineNumberExclusive; n++) t(n);
		}
		serialize() {
			return [this.startLineNumber, this.endLineNumberExclusive];
		}
		toOffsetRange() {
			return new V(this.startLineNumber - 1, this.endLineNumberExclusive - 1);
		}
		addMargin(t, n) {
			return new Le(this.startLineNumber - t, this.endLineNumberExclusive + n);
		}
	};
	s1 = O, s1.compareByStart = at((e) => e.startLineNumber, Pt);
	var un = class Lt {
		constructor(t = []) {
			this._normalizedRanges = t;
		}
		get ranges() {
			return this._normalizedRanges;
		}
		addRange(t) {
			if (t.length === 0) return;
			const n = ur(this._normalizedRanges, (s) => s.endLineNumberExclusive >= t.startLineNumber), r = lt(this._normalizedRanges, (s) => s.startLineNumber <= t.endLineNumberExclusive) + 1;
			if (n === r) this._normalizedRanges.splice(n, 0, t);
			else if (n === r - 1) {
				const s = this._normalizedRanges[n];
				this._normalizedRanges[n] = s.join(t);
			} else {
				const s = this._normalizedRanges[n].join(this._normalizedRanges[r - 1]).join(t);
				this._normalizedRanges.splice(n, r - n, s);
			}
		}
		contains(t) {
			const n = ot(this._normalizedRanges, (r) => r.startLineNumber <= t);
			return !!n && n.endLineNumberExclusive > t;
		}
		intersects(t) {
			const n = ot(this._normalizedRanges, (r) => r.startLineNumber < t.endLineNumberExclusive);
			return !!n && n.endLineNumberExclusive > t.startLineNumber;
		}
		getUnion(t) {
			if (this._normalizedRanges.length === 0) return t;
			if (t._normalizedRanges.length === 0) return this;
			const n = [];
			let r = 0, s = 0, i = null;
			for (; r < this._normalizedRanges.length || s < t._normalizedRanges.length;) {
				let o = null;
				if (r < this._normalizedRanges.length && s < t._normalizedRanges.length) {
					const l = this._normalizedRanges[r], u = t._normalizedRanges[s];
					l.startLineNumber < u.startLineNumber ? (o = l, r++) : (o = u, s++);
				} else r < this._normalizedRanges.length ? (o = this._normalizedRanges[r], r++) : (o = t._normalizedRanges[s], s++);
				i === null ? i = o : i.endLineNumberExclusive >= o.startLineNumber ? i = new O(i.startLineNumber, Math.max(i.endLineNumberExclusive, o.endLineNumberExclusive)) : (n.push(i), i = o);
			}
			return i !== null && n.push(i), new Lt(n);
		}
		subtractFrom(t) {
			const n = ur(this._normalizedRanges, (o) => o.endLineNumberExclusive >= t.startLineNumber), r = lt(this._normalizedRanges, (o) => o.startLineNumber <= t.endLineNumberExclusive) + 1;
			if (n === r) return new Lt([t]);
			const s = [];
			let i = t.startLineNumber;
			for (let o = n; o < r; o++) {
				const l = this._normalizedRanges[o];
				l.startLineNumber > i && s.push(new O(i, l.startLineNumber)), i = l.endLineNumberExclusive;
			}
			return i < t.endLineNumberExclusive && s.push(new O(i, t.endLineNumberExclusive)), new Lt(s);
		}
		toString() {
			return this._normalizedRanges.map((t) => t.toString()).join(", ");
		}
		getIntersection(t) {
			const n = [];
			let r = 0, s = 0;
			for (; r < this._normalizedRanges.length && s < t._normalizedRanges.length;) {
				const i = this._normalizedRanges[r], o = t._normalizedRanges[s], l = i.intersect(o);
				l && !l.isEmpty && n.push(l), i.endLineNumberExclusive < o.endLineNumberExclusive ? r++ : s++;
			}
			return new Lt(n);
		}
		getWithDelta(t) {
			return new Lt(this._normalizedRanges.map((n) => n.delta(t)));
		}
	}, hr, ze = class qe {
		static betweenPositions(t, n) {
			return t.lineNumber === n.lineNumber ? new qe(0, n.column - t.column) : new qe(n.lineNumber - t.lineNumber, n.column - 1);
		}
		static fromPosition(t) {
			return new qe(t.lineNumber - 1, t.column - 1);
		}
		static ofRange(t) {
			return qe.betweenPositions(t.getStartPosition(), t.getEndPosition());
		}
		static ofText(t) {
			let n = 0, r = 0;
			for (const s of t) s === `
` ? (n++, r = 0) : r += s.length;
			return new qe(n, r);
		}
		constructor(t, n) {
			this.lineCount = t, this.columnCount = n;
		}
		isGreaterThanOrEqualTo(t) {
			return this.lineCount !== t.lineCount ? this.lineCount > t.lineCount : this.columnCount >= t.columnCount;
		}
		add(t) {
			return t.lineCount === 0 ? new qe(this.lineCount, this.columnCount + t.columnCount) : new qe(this.lineCount + t.lineCount, t.columnCount);
		}
		createRange(t) {
			return this.lineCount === 0 ? new B(t.lineNumber, t.column, t.lineNumber, t.column + this.columnCount) : new B(t.lineNumber, t.column, t.lineNumber + this.lineCount, this.columnCount + 1);
		}
		toRange() {
			return new B(1, 1, this.lineCount + 1, this.columnCount + 1);
		}
		toLineRange() {
			return O.ofLength(1, this.lineCount + 1);
		}
		addToPosition(t) {
			return this.lineCount === 0 ? new z(t.lineNumber, t.column + this.columnCount) : new z(t.lineNumber + this.lineCount, this.columnCount + 1);
		}
		toString() {
			return `${this.lineCount},${this.columnCount}`;
		}
	};
	hr = ze, hr.zero = new hr(0, 0);
	var i1, Fl = class {
		getOffsetRange(e) {
			return new V(this.getOffset(e.getStartPosition()), this.getOffset(e.getEndPosition()));
		}
		getRange(e) {
			return B.fromPositions(this.getPosition(e.start), this.getPosition(e.endExclusive));
		}
		getStringReplacement(e) {
			return new ut.deps.StringReplacement(this.getOffsetRange(e.range), e.text);
		}
		getTextReplacement(e) {
			return new ut.deps.TextReplacement(this.getRange(e.replaceRange), e.newText);
		}
		getTextEdit(e) {
			const t = e.replacements.map((n) => this.getTextReplacement(n));
			return new ut.deps.TextEdit(t);
		}
	}, ut = class {
		static get deps() {
			if (!this._deps) throw new Error("Dependencies not set. Call _setDependencies first.");
			return this._deps;
		}
	};
	i1 = ut, i1._deps = void 0;
	function ql(e) {
		ut._deps = e;
	}
	var a1 = class extends Fl {
		constructor(e) {
			super(), this.text = e;
		}
		get lineStartOffsetByLineIdx() {
			return this._lineStartOffsetByLineIdx || this._computeLineOffsets(), this._lineStartOffsetByLineIdx;
		}
		get lineEndOffsetByLineIdx() {
			return this._lineEndOffsetByLineIdx || this._computeLineOffsets(), this._lineEndOffsetByLineIdx;
		}
		_computeLineOffsets() {
			this._lineStartOffsetByLineIdx = [], this._lineEndOffsetByLineIdx = [], this._lineStartOffsetByLineIdx.push(0);
			for (let e = 0; e < this.text.length; e++) this.text.charAt(e) === `
` && (this._lineStartOffsetByLineIdx.push(e + 1), e > 0 && this.text.charAt(e - 1) === "\r" ? this._lineEndOffsetByLineIdx.push(e - 1) : this._lineEndOffsetByLineIdx.push(e));
			this._lineEndOffsetByLineIdx.push(this.text.length);
		}
		getOffset(e) {
			const t = this._validatePosition(e);
			return this.lineStartOffsetByLineIdx[t.lineNumber - 1] + t.column - 1;
		}
		_validatePosition(e) {
			if (e.lineNumber < 1) return new z(1, 1);
			const t = this.textLength.lineCount + 1;
			if (e.lineNumber > t) return new z(t, this.getLineLength(t) + 1);
			if (e.column < 1) return new z(e.lineNumber, 1);
			const n = this.getLineLength(e.lineNumber);
			return e.column - 1 > n ? new z(e.lineNumber, n + 1) : e;
		}
		getPosition(e) {
			const t = lt(this.lineStartOffsetByLineIdx, (n) => n <= e);
			return new z(t + 1, e - this.lineStartOffsetByLineIdx[t] + 1);
		}
		get textLength() {
			const e = this.lineStartOffsetByLineIdx.length - 1;
			return new ut.deps.TextLength(e, this.text.length - this.lineStartOffsetByLineIdx[e]);
		}
		getLineLength(e) {
			return this.lineEndOffsetByLineIdx[e - 1] - this.lineStartOffsetByLineIdx[e - 1];
		}
	}, o1 = class {
		constructor() {
			this._transformer = void 0;
		}
		get endPositionExclusive() {
			return this.length.addToPosition(new z(1, 1));
		}
		get lineRange() {
			return this.length.toLineRange();
		}
		getValue() {
			return this.getValueOfRange(this.length.toRange());
		}
		getValueOfOffsetRange(e) {
			return this.getValueOfRange(this.getTransformer().getRange(e));
		}
		getLineLength(e) {
			return this.getValueOfRange(new B(e, 1, e, Number.MAX_SAFE_INTEGER)).length;
		}
		getTransformer() {
			return this._transformer || (this._transformer = new a1(this.getValue())), this._transformer;
		}
		getLineAt(e) {
			return this.getValueOfRange(new B(e, 1, e, Number.MAX_SAFE_INTEGER));
		}
	}, Bl = class extends o1 {
		constructor(e, t) {
			ka(t >= 1), super(), this._getLineContent = e, this._lineCount = t;
		}
		getValueOfRange(e) {
			if (e.startLineNumber === e.endLineNumber) return this._getLineContent(e.startLineNumber).substring(e.startColumn - 1, e.endColumn - 1);
			let t = this._getLineContent(e.startLineNumber).substring(e.startColumn - 1);
			for (let n = e.startLineNumber + 1; n < e.endLineNumber; n++) t += `
` + this._getLineContent(n);
			return t += `
` + this._getLineContent(e.endLineNumber).substring(0, e.endColumn - 1), t;
		}
		getLineLength(e) {
			return this._getLineContent(e).length;
		}
		get length() {
			const e = this._getLineContent(this._lineCount);
			return new ze(this._lineCount - 1, e.length);
		}
	}, ct = class extends Bl {
		constructor(e) {
			super((t) => e[t - 1], e.length);
		}
	}, cn = class extends o1 {
		constructor(e) {
			super(), this.value = e, this._t = new a1(this.value);
		}
		getValueOfRange(e) {
			return this._t.getOffsetRange(e).substring(this.value);
		}
		get length() {
			return this._t.textLength;
		}
		getTransformer() {
			return this._t;
		}
	}, l1 = class Nn {
		static fromStringEdit(t, n) {
			const r = t.replacements.map((s) => Dt.fromStringReplacement(s, n));
			return new Nn(r);
		}
		static fromParallelReplacementsUnsorted(t) {
			const n = t.slice().sort(at((r) => r.range, B.compareRangesUsingStarts));
			return new Nn(n);
		}
		constructor(t) {
			this.replacements = t, Rt(() => Mn(t, (n, r) => n.range.getEndPosition().isBeforeOrEqual(r.range.getStartPosition())));
		}
		normalize() {
			const t = [];
			for (const n of this.replacements) if (t.length > 0 && t[t.length - 1].range.getEndPosition().equals(n.range.getStartPosition())) {
				const r = t[t.length - 1];
				t[t.length - 1] = new Dt(r.range.plusRange(n.range), r.text + n.text);
			} else n.isEmpty || t.push(n);
			return new Nn(t);
		}
		mapPosition(t) {
			let n = 0, r = 0, s = 0;
			for (const i of this.replacements) {
				const o = i.range.getStartPosition();
				if (t.isBeforeOrEqual(o)) break;
				const l = i.range.getEndPosition(), u = ze.ofText(i.text);
				if (t.isBefore(l)) {
					const c = new z(o.lineNumber + n, o.column + (o.lineNumber + n === r ? s : 0));
					return hn(c, u.addToPosition(c));
				}
				o.lineNumber + n !== r && (s = 0), n += u.lineCount - (i.range.endLineNumber - i.range.startLineNumber), u.lineCount === 0 ? l.lineNumber !== o.lineNumber ? s += u.columnCount - (l.column - 1) : s += u.columnCount - (l.column - o.column) : s = u.columnCount, r = l.lineNumber + n;
			}
			return new z(t.lineNumber + n, t.column + (t.lineNumber + n === r ? s : 0));
		}
		mapRange(t) {
			function n(s) {
				return s instanceof z ? s : s.getStartPosition();
			}
			function r(s) {
				return s instanceof z ? s : s.getEndPosition();
			}
			return hn(n(this.mapPosition(t.getStartPosition())), r(this.mapPosition(t.getEndPosition())));
		}
		apply(t) {
			let n = "", r = new z(1, 1);
			for (const i of this.replacements) {
				const o = i.range, l = o.getStartPosition(), u = o.getEndPosition(), c = hn(r, l);
				c.isEmpty() || (n += t.getValueOfRange(c)), n += i.text, r = u;
			}
			const s = hn(r, t.endPositionExclusive);
			return s.isEmpty() || (n += t.getValueOfRange(s)), n;
		}
		applyToString(t) {
			const n = new cn(t);
			return this.apply(n);
		}
		getNewRanges() {
			const t = [];
			let n = 0, r = 0, s = 0;
			for (const i of this.replacements) {
				const o = ze.ofText(i.text), l = z.lift({
					lineNumber: i.range.startLineNumber + r,
					column: i.range.startColumn + (i.range.startLineNumber === n ? s : 0)
				}), u = o.createRange(l);
				t.push(u), r = u.endLineNumber - i.range.endLineNumber, s = u.endColumn - i.range.endColumn, n = i.range.endLineNumber;
			}
			return t;
		}
		toReplacement(t) {
			if (this.replacements.length === 0) throw new K();
			if (this.replacements.length === 1) return this.replacements[0];
			const n = this.replacements[0].range.getStartPosition(), r = this.replacements[this.replacements.length - 1].range.getEndPosition();
			let s = "";
			for (let i = 0; i < this.replacements.length; i++) {
				const o = this.replacements[i];
				if (s += o.text, i < this.replacements.length - 1) {
					const l = this.replacements[i + 1], u = B.fromPositions(o.range.getEndPosition(), l.range.getStartPosition()), c = t.getValueOfRange(u);
					s += c;
				}
			}
			return new Dt(B.fromPositions(n, r), s);
		}
		toString(t) {
			return t === void 0 ? this.replacements.map((n) => n.toString()).join(`
`) : typeof t == "string" ? this.toString(new cn(t)) : this.replacements.length === 0 ? "" : this.replacements.map((n) => {
				const s = t.getValueOfRange(n.range), i = B.fromPositions(new z(Math.max(1, n.range.startLineNumber - 1), 1), n.range.getStartPosition());
				let o = t.getValueOfRange(i);
				o.length > 10 && (o = "..." + o.substring(o.length - 10));
				const l = B.fromPositions(n.range.getEndPosition(), new z(n.range.endLineNumber + 1, 1));
				let u = t.getValueOfRange(l);
				u.length > 10 && (u = u.substring(0, 10) + "...");
				let c = s;
				if (c.length > 10) {
					const m = Math.floor(5);
					c = c.substring(0, m) + "..." + c.substring(c.length - m);
				}
				let h = n.text;
				if (h.length > 10) {
					const m = Math.floor(5);
					h = h.substring(0, m) + "..." + h.substring(h.length - m);
				}
				return c.length === 0 ? `${o}❰${h}❱${u}` : `${o}❰${c}↦${h}❱${u}`;
			}).join(`
`);
		}
	}, Dt = class Ye {
		static joinReplacements(t, n) {
			if (t.length === 0) throw new K();
			if (t.length === 1) return t[0];
			const r = t[0].range.getStartPosition(), s = t[t.length - 1].range.getEndPosition();
			let i = "";
			for (let o = 0; o < t.length; o++) {
				const l = t[o];
				if (i += l.text, o < t.length - 1) {
					const u = t[o + 1], c = B.fromPositions(l.range.getEndPosition(), u.range.getStartPosition()), h = n.getValueOfRange(c);
					i += h;
				}
			}
			return new Ye(B.fromPositions(r, s), i);
		}
		static fromStringReplacement(t, n) {
			return new Ye(n.getTransformer().getRange(t.replaceRange), t.newText);
		}
		static delete(t) {
			return new Ye(t, "");
		}
		constructor(t, n) {
			this.range = t, this.text = n;
		}
		get isEmpty() {
			return this.range.isEmpty() && this.text.length === 0;
		}
		static equals(t, n) {
			return t.range.equalsRange(n.range) && t.text === n.text;
		}
		equals(t) {
			return Ye.equals(this, t);
		}
		removeCommonPrefixAndSuffix(t) {
			return this.removeCommonPrefix(t).removeCommonSuffix(t);
		}
		removeCommonPrefix(t) {
			const n = t.getValueOfRange(this.range).replaceAll(`\r
`, `
`), r = this.text.replaceAll(`\r
`, `
`), s = Vn(n, r), i = ze.ofText(n.substring(0, s)).addToPosition(this.range.getStartPosition()), o = r.substring(s), l = B.fromPositions(i, this.range.getEndPosition());
			return new Ye(l, o);
		}
		removeCommonSuffix(t) {
			const n = t.getValueOfRange(this.range).replaceAll(`\r
`, `
`), r = this.text.replaceAll(`\r
`, `
`), s = $n(n, r), i = ze.ofText(n.substring(0, n.length - s)).addToPosition(this.range.getStartPosition()), o = r.substring(0, r.length - s), l = B.fromPositions(this.range.getStartPosition(), i);
			return new Ye(l, o);
		}
		toString() {
			const t = this.range.getStartPosition(), n = this.range.getEndPosition();
			return `(${t.lineNumber},${t.column} -> ${n.lineNumber},${n.column}): "${this.text}"`;
		}
	};
	function hn(e, t) {
		if (e.lineNumber === t.lineNumber && e.column === Number.MAX_SAFE_INTEGER) return B.fromPositions(t, t);
		if (!e.isBeforeOrEqual(t)) throw new K("start must be before end");
		return new B(e.lineNumber, e.column, t.lineNumber, t.column);
	}
	var Oe = class _t {
		static inverse(t, n, r) {
			const s = [];
			let i = 1, o = 1;
			for (const u of t) {
				const c = new _t(new O(i, u.original.startLineNumber), new O(o, u.modified.startLineNumber));
				c.modified.isEmpty || s.push(c), i = u.original.endLineNumberExclusive, o = u.modified.endLineNumberExclusive;
			}
			const l = new _t(new O(i, n + 1), new O(o, r + 1));
			return l.modified.isEmpty || s.push(l), s;
		}
		static clip(t, n, r) {
			const s = [];
			for (const i of t) {
				const o = i.original.intersect(n), l = i.modified.intersect(r);
				o && !o.isEmpty && l && !l.isEmpty && s.push(new _t(o, l));
			}
			return s;
		}
		constructor(t, n) {
			this.original = t, this.modified = n;
		}
		toString() {
			return `{${this.original.toString()}->${this.modified.toString()}}`;
		}
		flip() {
			return new _t(this.modified, this.original);
		}
		join(t) {
			return new _t(this.original.join(t.original), this.modified.join(t.modified));
		}
		toRangeMapping() {
			const t = this.original.toInclusiveRange(), n = this.modified.toInclusiveRange();
			if (t && n) return new we(t, n);
			if (this.original.startLineNumber === 1 || this.modified.startLineNumber === 1) {
				if (!(this.modified.startLineNumber === 1 && this.original.startLineNumber === 1)) throw new K("not a valid diff");
				return new we(new B(this.original.startLineNumber, 1, this.original.endLineNumberExclusive, 1), new B(this.modified.startLineNumber, 1, this.modified.endLineNumberExclusive, 1));
			} else return new we(new B(this.original.startLineNumber - 1, Number.MAX_SAFE_INTEGER, this.original.endLineNumberExclusive - 1, Number.MAX_SAFE_INTEGER), new B(this.modified.startLineNumber - 1, Number.MAX_SAFE_INTEGER, this.modified.endLineNumberExclusive - 1, Number.MAX_SAFE_INTEGER));
		}
		toRangeMapping2(t, n) {
			if (u1(this.original.endLineNumberExclusive, t) && u1(this.modified.endLineNumberExclusive, n)) return new we(new B(this.original.startLineNumber, 1, this.original.endLineNumberExclusive, 1), new B(this.modified.startLineNumber, 1, this.modified.endLineNumberExclusive, 1));
			if (!this.original.isEmpty && !this.modified.isEmpty) return new we(B.fromPositions(new z(this.original.startLineNumber, 1), ht(new z(this.original.endLineNumberExclusive - 1, Number.MAX_SAFE_INTEGER), t)), B.fromPositions(new z(this.modified.startLineNumber, 1), ht(new z(this.modified.endLineNumberExclusive - 1, Number.MAX_SAFE_INTEGER), n)));
			if (this.original.startLineNumber > 1 && this.modified.startLineNumber > 1) return new we(B.fromPositions(ht(new z(this.original.startLineNumber - 1, Number.MAX_SAFE_INTEGER), t), ht(new z(this.original.endLineNumberExclusive - 1, Number.MAX_SAFE_INTEGER), t)), B.fromPositions(ht(new z(this.modified.startLineNumber - 1, Number.MAX_SAFE_INTEGER), n), ht(new z(this.modified.endLineNumberExclusive - 1, Number.MAX_SAFE_INTEGER), n)));
			throw new K();
		}
	};
	function ht(e, t) {
		if (e.lineNumber < 1) return new z(1, 1);
		if (e.lineNumber > t.length) return new z(t.length, t[t.length - 1].length + 1);
		const n = t[e.lineNumber - 1];
		return e.column > n.length + 1 ? new z(e.lineNumber, n.length + 1) : e;
	}
	function u1(e, t) {
		return e >= 1 && e <= t.length;
	}
	var mt = class Rn extends Oe {
		static toTextEdit(t, n) {
			const r = [];
			for (const s of t) for (const i of s.innerChanges ?? []) {
				const o = i.toTextEdit(n);
				r.push(o);
			}
			return new l1(r);
		}
		static fromRangeMappings(t) {
			const n = O.join(t.map((s) => O.fromRangeInclusive(s.originalRange))), r = O.join(t.map((s) => O.fromRangeInclusive(s.modifiedRange)));
			return new Rn(n, r, t);
		}
		constructor(t, n, r) {
			super(t, n), this.innerChanges = r;
		}
		flip() {
			return new Rn(this.modified, this.original, this.innerChanges?.map((t) => t.flip()));
		}
		withInnerChangesFromLineRanges() {
			return new Rn(this.original, this.modified, [this.toRangeMapping()]);
		}
	}, we = class Wr {
		static fromEdit(t) {
			const n = t.getNewRanges();
			return t.replacements.map((r, s) => new Wr(r.range, n[s]));
		}
		static assertSorted(t) {
			for (let n = 1; n < t.length; n++) {
				const r = t[n - 1], s = t[n];
				if (!(r.originalRange.getEndPosition().isBeforeOrEqual(s.originalRange.getStartPosition()) && r.modifiedRange.getEndPosition().isBeforeOrEqual(s.modifiedRange.getStartPosition()))) throw new K("Range mappings must be sorted");
			}
		}
		constructor(t, n) {
			this.originalRange = t, this.modifiedRange = n;
		}
		toString() {
			return `{${this.originalRange.toString()}->${this.modifiedRange.toString()}}`;
		}
		flip() {
			return new Wr(this.modifiedRange, this.originalRange);
		}
		toTextEdit(t) {
			const n = t.getValueOfRange(this.modifiedRange);
			return new Dt(this.originalRange, n);
		}
	};
	function mn(e, t, n, r = !1) {
		const s = [];
		for (const i of Al(e.map((o) => Vl(o, t, n)), (o, l) => o.original.intersectsOrTouches(l.original) || o.modified.intersectsOrTouches(l.modified))) {
			const o = i[0], l = i[i.length - 1];
			s.push(new mt(o.original.join(l.original), o.modified.join(l.modified), i.map((u) => u.innerChanges[0])));
		}
		return Rt(() => !r && s.length > 0 && (s[0].modified.startLineNumber !== s[0].original.startLineNumber || n.length.lineCount - s[s.length - 1].modified.endLineNumberExclusive !== t.length.lineCount - s[s.length - 1].original.endLineNumberExclusive) ? !1 : Mn(s, (i, o) => o.original.startLineNumber - i.original.endLineNumberExclusive === o.modified.startLineNumber - i.modified.endLineNumberExclusive && i.original.endLineNumberExclusive < o.original.startLineNumber && i.modified.endLineNumberExclusive < o.modified.startLineNumber)), s;
	}
	function Vl(e, t, n) {
		let r = 0, s = 0;
		e.modifiedRange.endColumn === 1 && e.originalRange.endColumn === 1 && e.originalRange.startLineNumber + r <= e.originalRange.endLineNumber && e.modifiedRange.startLineNumber + r <= e.modifiedRange.endLineNumber && (s = -1), e.modifiedRange.startColumn - 1 >= n.getLineLength(e.modifiedRange.startLineNumber) && e.originalRange.startColumn - 1 >= t.getLineLength(e.originalRange.startLineNumber) && e.originalRange.startLineNumber <= e.originalRange.endLineNumber + s && e.modifiedRange.startLineNumber <= e.modifiedRange.endLineNumber + s && (r = 1);
		return new mt(new O(e.originalRange.startLineNumber + r, e.originalRange.endLineNumber + 1 + s), new O(e.modifiedRange.startLineNumber + r, e.modifiedRange.endLineNumber + 1 + s), [e]);
	}
	const $l = 3;
	var Wl = class {
		computeDiff(e, t, n) {
			const r = new zl(e, t, {
				maxComputationTime: n.maxComputationTimeMs,
				shouldIgnoreTrimWhitespace: n.ignoreTrimWhitespace,
				shouldComputeCharChanges: !0,
				shouldMakePrettyDiff: !0,
				shouldPostProcessCharChanges: !0
			}).computeDiff(), s = [];
			let i = null;
			for (const o of r.changes) {
				let l;
				o.originalEndLineNumber === 0 ? l = new O(o.originalStartLineNumber + 1, o.originalStartLineNumber + 1) : l = new O(o.originalStartLineNumber, o.originalEndLineNumber + 1);
				let u;
				o.modifiedEndLineNumber === 0 ? u = new O(o.modifiedStartLineNumber + 1, o.modifiedStartLineNumber + 1) : u = new O(o.modifiedStartLineNumber, o.modifiedEndLineNumber + 1);
				let c = new mt(l, u, o.charChanges?.map((h) => new we(new B(h.originalStartLineNumber, h.originalStartColumn, h.originalEndLineNumber, h.originalEndColumn), new B(h.modifiedStartLineNumber, h.modifiedStartColumn, h.modifiedEndLineNumber, h.modifiedEndColumn))));
				i && (i.modified.endLineNumberExclusive === c.modified.startLineNumber || i.original.endLineNumberExclusive === c.original.startLineNumber) && (c = new mt(i.original.join(c.original), i.modified.join(c.modified), i.innerChanges && c.innerChanges ? i.innerChanges.concat(c.innerChanges) : void 0), s.pop()), s.push(c), i = c;
			}
			return Rt(() => Mn(s, (o, l) => l.original.startLineNumber - o.original.endLineNumberExclusive === l.modified.startLineNumber - o.modified.endLineNumberExclusive && o.original.endLineNumberExclusive < l.original.startLineNumber && o.modified.endLineNumberExclusive < l.modified.startLineNumber)), new Tt(s, [], r.quitEarly);
		}
	};
	function c1(e, t, n, r) {
		return new On(e, t, n).ComputeDiff(r);
	}
	var h1 = class {
		constructor(e) {
			const t = [], n = [];
			for (let r = 0, s = e.length; r < s; r++) t[r] = fr(e[r], 1), n[r] = gr(e[r], 1);
			this.lines = e, this._startColumns = t, this._endColumns = n;
		}
		getElements() {
			const e = [];
			for (let t = 0, n = this.lines.length; t < n; t++) e[t] = this.lines[t].substring(this._startColumns[t] - 1, this._endColumns[t] - 1);
			return e;
		}
		getStrictElement(e) {
			return this.lines[e];
		}
		getStartLineNumber(e) {
			return e + 1;
		}
		getEndLineNumber(e) {
			return e + 1;
		}
		createCharSequence(e, t, n) {
			const r = [], s = [], i = [];
			let o = 0;
			for (let l = t; l <= n; l++) {
				const u = this.lines[l], c = e ? this._startColumns[l] : 1, h = e ? this._endColumns[l] : u.length + 1;
				for (let m = c; m < h; m++) r[o] = u.charCodeAt(m - 1), s[o] = l + 1, i[o] = m, o++;
				!e && l < n && (r[o] = 10, s[o] = l + 1, i[o] = u.length + 1, o++);
			}
			return new Ul(r, s, i);
		}
	}, Ul = class {
		constructor(e, t, n) {
			this._charCodes = e, this._lineNumbers = t, this._columns = n;
		}
		toString() {
			return "[" + this._charCodes.map((e, t) => (e === 10 ? "\\n" : String.fromCharCode(e)) + `-(${this._lineNumbers[t]},${this._columns[t]})`).join(", ") + "]";
		}
		_assertIndex(e, t) {
			if (e < 0 || e >= t.length) throw new Error("Illegal index");
		}
		getElements() {
			return this._charCodes;
		}
		getStartLineNumber(e) {
			return e > 0 && e === this._lineNumbers.length ? this.getEndLineNumber(e - 1) : (this._assertIndex(e, this._lineNumbers), this._lineNumbers[e]);
		}
		getEndLineNumber(e) {
			return e === -1 ? this.getStartLineNumber(e + 1) : (this._assertIndex(e, this._lineNumbers), this._charCodes[e] === 10 ? this._lineNumbers[e] + 1 : this._lineNumbers[e]);
		}
		getStartColumn(e) {
			return e > 0 && e === this._columns.length ? this.getEndColumn(e - 1) : (this._assertIndex(e, this._columns), this._columns[e]);
		}
		getEndColumn(e) {
			return e === -1 ? this.getStartColumn(e + 1) : (this._assertIndex(e, this._columns), this._charCodes[e] === 10 ? 1 : this._columns[e] + 1);
		}
	}, fn = class va {
		constructor(t, n, r, s, i, o, l, u) {
			this.originalStartLineNumber = t, this.originalStartColumn = n, this.originalEndLineNumber = r, this.originalEndColumn = s, this.modifiedStartLineNumber = i, this.modifiedStartColumn = o, this.modifiedEndLineNumber = l, this.modifiedEndColumn = u;
		}
		static createFromDiffChange(t, n, r) {
			const s = n.getStartLineNumber(t.originalStart), i = n.getStartColumn(t.originalStart), o = n.getEndLineNumber(t.originalStart + t.originalLength - 1), l = n.getEndColumn(t.originalStart + t.originalLength - 1), u = r.getStartLineNumber(t.modifiedStart), c = r.getStartColumn(t.modifiedStart), h = r.getEndLineNumber(t.modifiedStart + t.modifiedLength - 1), m = r.getEndColumn(t.modifiedStart + t.modifiedLength - 1);
			return new va(s, i, o, l, u, c, h, m);
		}
	};
	function Hl(e) {
		if (e.length <= 1) return e;
		const t = [e[0]];
		let n = t[0];
		for (let r = 1, s = e.length; r < s; r++) {
			const i = e[r], o = i.originalStart - (n.originalStart + n.originalLength), l = i.modifiedStart - (n.modifiedStart + n.modifiedLength);
			Math.min(o, l) < $l ? (n.originalLength = i.originalStart + i.originalLength - n.originalStart, n.modifiedLength = i.modifiedStart + i.modifiedLength - n.modifiedStart) : (t.push(i), n = i);
		}
		return t;
	}
	var mr = class ya {
		constructor(t, n, r, s, i) {
			this.originalStartLineNumber = t, this.originalEndLineNumber = n, this.modifiedStartLineNumber = r, this.modifiedEndLineNumber = s, this.charChanges = i;
		}
		static createFromDiffResult(t, n, r, s, i, o, l) {
			let u, c, h, m, g;
			if (n.originalLength === 0 ? (u = r.getStartLineNumber(n.originalStart) - 1, c = 0) : (u = r.getStartLineNumber(n.originalStart), c = r.getEndLineNumber(n.originalStart + n.originalLength - 1)), n.modifiedLength === 0 ? (h = s.getStartLineNumber(n.modifiedStart) - 1, m = 0) : (h = s.getStartLineNumber(n.modifiedStart), m = s.getEndLineNumber(n.modifiedStart + n.modifiedLength - 1)), o && n.originalLength > 0 && n.originalLength < 20 && n.modifiedLength > 0 && n.modifiedLength < 20 && i()) {
				const f = r.createCharSequence(t, n.originalStart, n.originalStart + n.originalLength - 1), d = s.createCharSequence(t, n.modifiedStart, n.modifiedStart + n.modifiedLength - 1);
				if (f.getElements().length > 0 && d.getElements().length > 0) {
					let p = c1(f, d, i, !0).changes;
					l && (p = Hl(p)), g = [];
					for (let y = 0, v = p.length; y < v; y++) g.push(fn.createFromDiffChange(p[y], f, d));
				}
			}
			return new ya(u, c, h, m, g);
		}
	}, zl = class {
		constructor(e, t, n) {
			this.shouldComputeCharChanges = n.shouldComputeCharChanges, this.shouldPostProcessCharChanges = n.shouldPostProcessCharChanges, this.shouldIgnoreTrimWhitespace = n.shouldIgnoreTrimWhitespace, this.shouldMakePrettyDiff = n.shouldMakePrettyDiff, this.originalLines = e, this.modifiedLines = t, this.original = new h1(e), this.modified = new h1(t), this.continueLineDiff = m1(n.maxComputationTime), this.continueCharDiff = m1(n.maxComputationTime === 0 ? 0 : Math.min(n.maxComputationTime, 5e3));
		}
		computeDiff() {
			if (this.original.lines.length === 1 && this.original.lines[0].length === 0) return this.modified.lines.length === 1 && this.modified.lines[0].length === 0 ? {
				quitEarly: !1,
				changes: []
			} : {
				quitEarly: !1,
				changes: [{
					originalStartLineNumber: 1,
					originalEndLineNumber: 1,
					modifiedStartLineNumber: 1,
					modifiedEndLineNumber: this.modified.lines.length,
					charChanges: void 0
				}]
			};
			if (this.modified.lines.length === 1 && this.modified.lines[0].length === 0) return {
				quitEarly: !1,
				changes: [{
					originalStartLineNumber: 1,
					originalEndLineNumber: this.original.lines.length,
					modifiedStartLineNumber: 1,
					modifiedEndLineNumber: 1,
					charChanges: void 0
				}]
			};
			const e = c1(this.original, this.modified, this.continueLineDiff, this.shouldMakePrettyDiff), t = e.changes, n = e.quitEarly;
			if (this.shouldIgnoreTrimWhitespace) {
				const o = [];
				for (let l = 0, u = t.length; l < u; l++) o.push(mr.createFromDiffResult(this.shouldIgnoreTrimWhitespace, t[l], this.original, this.modified, this.continueCharDiff, this.shouldComputeCharChanges, this.shouldPostProcessCharChanges));
				return {
					quitEarly: n,
					changes: o
				};
			}
			const r = [];
			let s = 0, i = 0;
			for (let o = -1, l = t.length; o < l; o++) {
				const u = o + 1 < l ? t[o + 1] : null, c = u ? u.originalStart : this.originalLines.length, h = u ? u.modifiedStart : this.modifiedLines.length;
				for (; s < c && i < h;) {
					const m = this.originalLines[s], g = this.modifiedLines[i];
					if (m !== g) {
						{
							let f = fr(m, 1), d = fr(g, 1);
							for (; f > 1 && d > 1 && m.charCodeAt(f - 2) === g.charCodeAt(d - 2);) f--, d--;
							(f > 1 || d > 1) && this._pushTrimWhitespaceCharChange(r, s + 1, 1, f, i + 1, 1, d);
						}
						{
							let f = gr(m, 1), d = gr(g, 1);
							const p = m.length + 1, y = g.length + 1;
							for (; f < p && d < y && m.charCodeAt(f - 1) === m.charCodeAt(d - 1);) f++, d++;
							(f < p || d < y) && this._pushTrimWhitespaceCharChange(r, s + 1, f, p, i + 1, d, y);
						}
					}
					s++, i++;
				}
				u && (r.push(mr.createFromDiffResult(this.shouldIgnoreTrimWhitespace, u, this.original, this.modified, this.continueCharDiff, this.shouldComputeCharChanges, this.shouldPostProcessCharChanges)), s += u.originalLength, i += u.modifiedLength);
			}
			return {
				quitEarly: n,
				changes: r
			};
		}
		_pushTrimWhitespaceCharChange(e, t, n, r, s, i, o) {
			if (this._mergeTrimWhitespaceCharChange(e, t, n, r, s, i, o)) return;
			let l;
			this.shouldComputeCharChanges && (l = [new fn(t, n, t, r, s, i, s, o)]), e.push(new mr(t, t, s, s, l));
		}
		_mergeTrimWhitespaceCharChange(e, t, n, r, s, i, o) {
			const l = e.length;
			if (l === 0) return !1;
			const u = e[l - 1];
			return u.originalEndLineNumber === 0 || u.modifiedEndLineNumber === 0 ? !1 : u.originalEndLineNumber === t && u.modifiedEndLineNumber === s ? (this.shouldComputeCharChanges && u.charChanges && u.charChanges.push(new fn(t, n, t, r, s, i, s, o)), !0) : u.originalEndLineNumber + 1 === t && u.modifiedEndLineNumber + 1 === s ? (u.originalEndLineNumber = t, u.modifiedEndLineNumber = s, this.shouldComputeCharChanges && u.charChanges && u.charChanges.push(new fn(t, n, t, r, s, i, s, o)), !0) : !1;
		}
	};
	function fr(e, t) {
		const n = co(e);
		return n === -1 ? t : n + 1;
	}
	function gr(e, t) {
		const n = ho(e);
		return n === -1 ? t : n + 2;
	}
	function m1(e) {
		if (e === 0) return () => !0;
		const t = Date.now();
		return () => Date.now() - t < e;
	}
	var It, dr, ft = class Ur {
		static trivial(t, n) {
			return new Ur([new he(V.ofLength(t.length), V.ofLength(n.length))], !1);
		}
		static trivialTimedOut(t, n) {
			return new Ur([new he(V.ofLength(t.length), V.ofLength(n.length))], !0);
		}
		constructor(t, n) {
			this.diffs = t, this.hitTimeout = n;
		}
	}, he = class ke {
		static invert(t, n) {
			const r = [];
			return Ml(t, (s, i) => {
				r.push(ke.fromOffsetPairs(s ? s.getEndExclusives() : De.zero, i ? i.getStarts() : new De(n, (s ? s.seq2Range.endExclusive - s.seq1Range.endExclusive : 0) + n)));
			}), r;
		}
		static fromOffsetPairs(t, n) {
			return new ke(new V(t.offset1, n.offset1), new V(t.offset2, n.offset2));
		}
		static assertSorted(t) {
			let n;
			for (const r of t) {
				if (n && !(n.seq1Range.endExclusive <= r.seq1Range.start && n.seq2Range.endExclusive <= r.seq2Range.start)) throw new K("Sequence diffs must be sorted");
				n = r;
			}
		}
		constructor(t, n) {
			this.seq1Range = t, this.seq2Range = n;
		}
		swap() {
			return new ke(this.seq2Range, this.seq1Range);
		}
		toString() {
			return `${this.seq1Range} <-> ${this.seq2Range}`;
		}
		join(t) {
			return new ke(this.seq1Range.join(t.seq1Range), this.seq2Range.join(t.seq2Range));
		}
		delta(t) {
			return t === 0 ? this : new ke(this.seq1Range.delta(t), this.seq2Range.delta(t));
		}
		deltaStart(t) {
			return t === 0 ? this : new ke(this.seq1Range.deltaStart(t), this.seq2Range.deltaStart(t));
		}
		deltaEnd(t) {
			return t === 0 ? this : new ke(this.seq1Range.deltaEnd(t), this.seq2Range.deltaEnd(t));
		}
		intersect(t) {
			const n = this.seq1Range.intersect(t.seq1Range), r = this.seq2Range.intersect(t.seq2Range);
			if (!(!n || !r)) return new ke(n, r);
		}
		getStarts() {
			return new De(this.seq1Range.start, this.seq2Range.start);
		}
		getEndExclusives() {
			return new De(this.seq1Range.endExclusive, this.seq2Range.endExclusive);
		}
	}, De = class La {
		constructor(t, n) {
			this.offset1 = t, this.offset2 = n;
		}
		toString() {
			return `${this.offset1} <-> ${this.offset2}`;
		}
		delta(t) {
			return t === 0 ? this : new La(this.offset1 + t, this.offset2 + t);
		}
		equals(t) {
			return this.offset1 === t.offset1 && this.offset2 === t.offset2;
		}
	};
	It = De, It.zero = new It(0, 0), It.max = new It(Number.MAX_SAFE_INTEGER, Number.MAX_SAFE_INTEGER);
	var gn = class {
		isValid() {
			return !0;
		}
	};
	dr = gn, dr.instance = new dr();
	var Ol = class {
		constructor(e) {
			if (this.timeout = e, this.startTime = Date.now(), this.valid = !0, e <= 0) throw new K("timeout must be positive");
		}
		isValid() {
			return !(Date.now() - this.startTime < this.timeout) && this.valid && (this.valid = !1), this.valid;
		}
	}, f1, pr = class {
		constructor(e, t) {
			this.width = e, this.height = t, this.array = [], this.array = new Array(e * t);
		}
		get(e, t) {
			return this.array[e + t * this.width];
		}
		set(e, t, n) {
			this.array[e + t * this.width] = n;
		}
	};
	function wr(e) {
		return e === 32 || e === 9;
	}
	var br = class Hr {
		static getKey(t) {
			let n = this.chrKeys.get(t);
			return n === void 0 && (n = this.chrKeys.size, this.chrKeys.set(t, n)), n;
		}
		constructor(t, n, r) {
			this.range = t, this.lines = n, this.source = r, this.histogram = [];
			let s = 0;
			for (let i = t.startLineNumber - 1; i < t.endLineNumberExclusive - 1; i++) {
				const o = n[i];
				for (let u = 0; u < o.length; u++) {
					s++;
					const c = o[u], h = Hr.getKey(c);
					this.histogram[h] = (this.histogram[h] || 0) + 1;
				}
				s++;
				const l = Hr.getKey(`
`);
				this.histogram[l] = (this.histogram[l] || 0) + 1;
			}
			this.totalCount = s;
		}
		computeSimilarity(t) {
			let n = 0;
			const r = Math.max(this.histogram.length, t.histogram.length);
			for (let s = 0; s < r; s++) n += Math.abs((this.histogram[s] ?? 0) - (t.histogram[s] ?? 0));
			return 1 - n / (this.totalCount + t.totalCount);
		}
	};
	f1 = br, f1.chrKeys = /* @__PURE__ */ new Map();
	var jl = class {
		compute(e, t, n = gn.instance, r) {
			if (e.length === 0 || t.length === 0) return ft.trivial(e, t);
			const s = new pr(e.length, t.length), i = new pr(e.length, t.length), o = new pr(e.length, t.length);
			for (let f = 0; f < e.length; f++) for (let d = 0; d < t.length; d++) {
				if (!n.isValid()) return ft.trivialTimedOut(e, t);
				const p = f === 0 ? 0 : s.get(f - 1, d), y = d === 0 ? 0 : s.get(f, d - 1);
				let v;
				e.getElement(f) === t.getElement(d) ? (f === 0 || d === 0 ? v = 0 : v = s.get(f - 1, d - 1), f > 0 && d > 0 && i.get(f - 1, d - 1) === 3 && (v += o.get(f - 1, d - 1)), v += r ? r(f, d) : 1) : v = -1;
				const L = Math.max(p, y, v);
				if (L === v) {
					const b = f > 0 && d > 0 ? o.get(f - 1, d - 1) : 0;
					o.set(f, d, b + 1), i.set(f, d, 3);
				} else L === p ? (o.set(f, d, 0), i.set(f, d, 1)) : L === y && (o.set(f, d, 0), i.set(f, d, 2));
				s.set(f, d, L);
			}
			const l = [];
			let u = e.length, c = t.length;
			function h(f, d) {
				(f + 1 !== u || d + 1 !== c) && l.push(new he(new V(f + 1, u), new V(d + 1, c))), u = f, c = d;
			}
			let m = e.length - 1, g = t.length - 1;
			for (; m >= 0 && g >= 0;) i.get(m, g) === 3 ? (h(m, g), m--, g--) : i.get(m, g) === 1 ? m-- : g--;
			return h(-1, -1), l.reverse(), new ft(l, !1);
		}
	}, g1 = class {
		compute(e, t, n = gn.instance) {
			if (e.length === 0 || t.length === 0) return ft.trivial(e, t);
			const r = e, s = t;
			function i(d, p) {
				for (; d < r.length && p < s.length && r.getElement(d) === s.getElement(p);) d++, p++;
				return d;
			}
			let o = 0;
			const l = new Gl();
			l.set(0, i(0, 0));
			const u = new Xl();
			u.set(0, l.get(0) === 0 ? null : new d1(null, 0, 0, l.get(0)));
			let c = 0;
			e: for (;;) {
				if (o++, !n.isValid()) return ft.trivialTimedOut(r, s);
				const d = -Math.min(o, s.length + o % 2), p = Math.min(o, r.length + o % 2);
				for (c = d; c <= p; c += 2) {
					const y = c === p ? -1 : l.get(c + 1), v = c === d ? -1 : l.get(c - 1) + 1, L = Math.min(Math.max(y, v), r.length), b = L - c;
					if (L > r.length || b > s.length) continue;
					const x = i(L, b);
					l.set(c, x);
					const N = L === y ? u.get(c + 1) : u.get(c - 1);
					if (u.set(c, x !== L ? new d1(N, L, b, x - L) : N), l.get(c) === r.length && l.get(c) - c === s.length) break e;
				}
			}
			let h = u.get(c);
			const m = [];
			let g = r.length, f = s.length;
			for (;;) {
				const d = h ? h.x + h.length : 0, p = h ? h.y + h.length : 0;
				if ((d !== g || p !== f) && m.push(new he(new V(d, g), new V(p, f))), !h) break;
				g = h.x, f = h.y, h = h.prev;
			}
			return m.reverse(), new ft(m, !1);
		}
	}, d1 = class {
		constructor(e, t, n, r) {
			this.prev = e, this.x = t, this.y = n, this.length = r;
		}
	}, Gl = class {
		constructor() {
			this.positiveArr = /* @__PURE__ */ new Int32Array(10), this.negativeArr = /* @__PURE__ */ new Int32Array(10);
		}
		get(e) {
			return e < 0 ? (e = -e - 1, this.negativeArr[e]) : this.positiveArr[e];
		}
		set(e, t) {
			if (e < 0) {
				if (e = -e - 1, e >= this.negativeArr.length) {
					const n = this.negativeArr;
					this.negativeArr = new Int32Array(n.length * 2), this.negativeArr.set(n);
				}
				this.negativeArr[e] = t;
			} else {
				if (e >= this.positiveArr.length) {
					const n = this.positiveArr;
					this.positiveArr = new Int32Array(n.length * 2), this.positiveArr.set(n);
				}
				this.positiveArr[e] = t;
			}
		}
	}, Xl = class {
		constructor() {
			this.positiveArr = [], this.negativeArr = [];
		}
		get(e) {
			return e < 0 ? (e = -e - 1, this.negativeArr[e]) : this.positiveArr[e];
		}
		set(e, t) {
			e < 0 ? (e = -e - 1, this.negativeArr[e] = t) : this.positiveArr[e] = t;
		}
	}, dn = class {
		constructor(e, t, n) {
			this.lines = e, this.range = t, this.considerWhitespaceChanges = n, this.elements = [], this.firstElementOffsetByLineIdx = [], this.lineStartOffsets = [], this.trimmedWsLengthsByLineIdx = [], this.firstElementOffsetByLineIdx.push(0);
			for (let r = this.range.startLineNumber; r <= this.range.endLineNumber; r++) {
				let s = e[r - 1], i = 0;
				r === this.range.startLineNumber && this.range.startColumn > 1 && (i = this.range.startColumn - 1, s = s.substring(i)), this.lineStartOffsets.push(i);
				let o = 0;
				if (!n) {
					const u = s.trimStart();
					o = s.length - u.length, s = u.trimEnd();
				}
				this.trimmedWsLengthsByLineIdx.push(o);
				const l = r === this.range.endLineNumber ? Math.min(this.range.endColumn - 1 - i - o, s.length) : s.length;
				for (let u = 0; u < l; u++) this.elements.push(s.charCodeAt(u));
				r < this.range.endLineNumber && (this.elements.push(10), this.firstElementOffsetByLineIdx.push(this.elements.length));
			}
		}
		toString() {
			return `Slice: "${this.text}"`;
		}
		get text() {
			return this.getText(new V(0, this.length));
		}
		getText(e) {
			return this.elements.slice(e.start, e.endExclusive).map((t) => String.fromCharCode(t)).join("");
		}
		getElement(e) {
			return this.elements[e];
		}
		get length() {
			return this.elements.length;
		}
		getBoundaryScore(e) {
			const t = b1(e > 0 ? this.elements[e - 1] : -1), n = b1(e < this.elements.length ? this.elements[e] : -1);
			if (t === 7 && n === 8) return 0;
			if (t === 8) return 150;
			let r = 0;
			return t !== n && (r += 10, t === 0 && n === 1 && (r += 1)), r += w1(t), r += w1(n), r;
		}
		translateOffset(e, t = "right") {
			const n = lt(this.firstElementOffsetByLineIdx, (s) => s <= e), r = e - this.firstElementOffsetByLineIdx[n];
			return new z(this.range.startLineNumber + n, 1 + this.lineStartOffsets[n] + r + (r === 0 && t === "left" ? 0 : this.trimmedWsLengthsByLineIdx[n]));
		}
		translateRange(e) {
			const t = this.translateOffset(e.start, "right"), n = this.translateOffset(e.endExclusive, "left");
			return n.isBefore(t) ? B.fromPositions(n, n) : B.fromPositions(t, n);
		}
		findWordContaining(e) {
			if (e < 0 || e >= this.elements.length || !gt(this.elements[e])) return;
			let t = e;
			for (; t > 0 && gt(this.elements[t - 1]);) t--;
			let n = e;
			for (; n < this.elements.length && gt(this.elements[n]);) n++;
			return new V(t, n);
		}
		findSubWordContaining(e) {
			if (e < 0 || e >= this.elements.length || !gt(this.elements[e])) return;
			let t = e;
			for (; t > 0 && gt(this.elements[t - 1]) && !p1(this.elements[t]);) t--;
			let n = e;
			for (; n < this.elements.length && gt(this.elements[n]) && !p1(this.elements[n]);) n++;
			return new V(t, n);
		}
		countLinesIn(e) {
			return this.translateOffset(e.endExclusive).lineNumber - this.translateOffset(e.start).lineNumber;
		}
		isStronglyEqual(e, t) {
			return this.elements[e] === this.elements[t];
		}
		extendToFullLines(e) {
			return new V(ot(this.firstElementOffsetByLineIdx, (t) => t <= e.start) ?? 0, Il(this.firstElementOffsetByLineIdx, (t) => e.endExclusive <= t) ?? this.elements.length);
		}
	};
	function gt(e) {
		return e >= 97 && e <= 122 || e >= 65 && e <= 90 || e >= 48 && e <= 57;
	}
	function p1(e) {
		return e >= 65 && e <= 90;
	}
	const Ql = {
		0: 0,
		1: 0,
		2: 0,
		3: 10,
		4: 2,
		5: 30,
		6: 3,
		7: 10,
		8: 10
	};
	function w1(e) {
		return Ql[e];
	}
	function b1(e) {
		return e === 10 ? 8 : e === 13 ? 7 : wr(e) ? 6 : e >= 97 && e <= 122 ? 0 : e >= 65 && e <= 90 ? 1 : e >= 48 && e <= 57 ? 2 : e === -1 ? 3 : e === 44 || e === 59 ? 5 : 4;
	}
	function Yl(e, t, n, r, s, i) {
		let { moves: o, excludedChanges: l } = Zl(e, t, n, i);
		if (!i.isValid()) return [];
		const u = Kl(e.filter((c) => !l.has(c)), r, s, t, n, i);
		return Tl(o, u), o = e0(o), o = o.filter((c) => {
			const h = c.original.toOffsetRange().slice(t).map((m) => m.trim());
			return h.join(`
`).length >= 15 && Jl(h, (m) => m.length >= 2) >= 2;
		}), o = t0(e, o), o;
	}
	function Jl(e, t) {
		let n = 0;
		for (const r of e) t(r) && n++;
		return n;
	}
	function Zl(e, t, n, r) {
		const s = [], i = e.filter((u) => u.modified.isEmpty && u.original.length >= 3).map((u) => new br(u.original, t, u)), o = new Set(e.filter((u) => u.original.isEmpty && u.modified.length >= 3).map((u) => new br(u.modified, n, u))), l = /* @__PURE__ */ new Set();
		for (const u of i) {
			let c = -1, h;
			for (const m of o) {
				const g = u.computeSimilarity(m);
				g > c && (c = g, h = m);
			}
			if (c > .9 && h && (o.delete(h), s.push(new Oe(u.range, h.range)), l.add(u.source), l.add(h.source)), !r.isValid()) return {
				moves: s,
				excludedChanges: l
			};
		}
		return {
			moves: s,
			excludedChanges: l
		};
	}
	function Kl(e, t, n, r, s, i) {
		const o = [], l = new wl();
		for (const g of e) for (let f = g.original.startLineNumber; f < g.original.endLineNumberExclusive - 2; f++) {
			const d = `${t[f - 1]}:${t[f + 1 - 1]}:${t[f + 2 - 1]}`;
			l.add(d, { range: new O(f, f + 3) });
		}
		const u = [];
		e.sort(at((g) => g.modified.startLineNumber, Pt));
		for (const g of e) {
			let f = [];
			for (let d = g.modified.startLineNumber; d < g.modified.endLineNumberExclusive - 2; d++) {
				const p = `${n[d - 1]}:${n[d + 1 - 1]}:${n[d + 2 - 1]}`, y = new O(d, d + 3), v = [];
				l.forEach(p, ({ range: L }) => {
					for (const x of f) if (x.originalLineRange.endLineNumberExclusive + 1 === L.endLineNumberExclusive && x.modifiedLineRange.endLineNumberExclusive + 1 === y.endLineNumberExclusive) {
						x.originalLineRange = new O(x.originalLineRange.startLineNumber, L.endLineNumberExclusive), x.modifiedLineRange = new O(x.modifiedLineRange.startLineNumber, y.endLineNumberExclusive), v.push(x);
						return;
					}
					const b = {
						modifiedLineRange: y,
						originalLineRange: L
					};
					u.push(b), v.push(b);
				}), f = v;
			}
			if (!i.isValid()) return [];
		}
		u.sort(Pl(at((g) => g.modifiedLineRange.length, Pt)));
		const c = new un(), h = new un();
		for (const g of u) {
			const f = g.modifiedLineRange.startLineNumber - g.originalLineRange.startLineNumber, d = c.subtractFrom(g.modifiedLineRange), p = h.subtractFrom(g.originalLineRange).getWithDelta(f), y = d.getIntersection(p);
			for (const v of y.ranges) {
				if (v.length < 3) continue;
				const L = v, b = v.delta(-f);
				o.push(new Oe(b, L)), c.addRange(L), h.addRange(b);
			}
		}
		o.sort(at((g) => g.original.startLineNumber, Pt));
		const m = new cr(e);
		for (let g = 0; g < o.length; g++) {
			const f = o[g], d = m.findLastMonotonous((R) => R.original.startLineNumber <= f.original.startLineNumber), p = ot(e, (R) => R.modified.startLineNumber <= f.modified.startLineNumber), y = Math.max(f.original.startLineNumber - d.original.startLineNumber, f.modified.startLineNumber - p.modified.startLineNumber), v = m.findLastMonotonous((R) => R.original.startLineNumber < f.original.endLineNumberExclusive), L = ot(e, (R) => R.modified.startLineNumber < f.modified.endLineNumberExclusive), b = Math.max(v.original.endLineNumberExclusive - f.original.endLineNumberExclusive, L.modified.endLineNumberExclusive - f.modified.endLineNumberExclusive);
			let x;
			for (x = 0; x < y; x++) {
				const R = f.original.startLineNumber - x - 1, _ = f.modified.startLineNumber - x - 1;
				if (R < 1 || _ < 1 || c.contains(_) || h.contains(R) || !v1(r[R - 1], s[_ - 1], i)) break;
			}
			x > 0 && (h.addRange(new O(f.original.startLineNumber - x, f.original.startLineNumber)), c.addRange(new O(f.modified.startLineNumber - x, f.modified.startLineNumber)));
			let N;
			for (N = 0; N < b; N++) {
				const R = f.original.endLineNumberExclusive + N, _ = f.modified.endLineNumberExclusive + N;
				if (R > r.length || _ > s.length || c.contains(_) || h.contains(R) || !v1(r[R - 1], s[_ - 1], i)) break;
			}
			N > 0 && (h.addRange(new O(f.original.endLineNumberExclusive, f.original.endLineNumberExclusive + N)), c.addRange(new O(f.modified.endLineNumberExclusive, f.modified.endLineNumberExclusive + N))), (x > 0 || N > 0) && (o[g] = new Oe(new O(f.original.startLineNumber - x, f.original.endLineNumberExclusive + N), new O(f.modified.startLineNumber - x, f.modified.endLineNumberExclusive + N)));
		}
		return o;
	}
	function v1(e, t, n) {
		if (e.trim() === t.trim()) return !0;
		if (e.length > 300 && t.length > 300) return !1;
		const r = new g1().compute(new dn([e], new B(1, 1, 1, e.length), !1), new dn([t], new B(1, 1, 1, t.length), !1), n);
		let s = 0;
		const i = he.invert(r.diffs, e.length);
		for (const u of i) u.seq1Range.forEach((c) => {
			wr(e.charCodeAt(c)) || s++;
		});
		function o(u) {
			let c = 0;
			for (let h = 0; h < e.length; h++) wr(u.charCodeAt(h)) || c++;
			return c;
		}
		const l = o(e.length > t.length ? e : t);
		return s / l > .6 && l > 10;
	}
	function e0(e) {
		if (e.length === 0) return e;
		e.sort(at((n) => n.original.startLineNumber, Pt));
		const t = [e[0]];
		for (let n = 1; n < e.length; n++) {
			const r = t[t.length - 1], s = e[n], i = s.original.startLineNumber - r.original.endLineNumberExclusive, o = s.modified.startLineNumber - r.modified.endLineNumberExclusive;
			if (i >= 0 && o >= 0 && i + o <= 2) {
				t[t.length - 1] = r.join(s);
				continue;
			}
			t.push(s);
		}
		return t;
	}
	function t0(e, t) {
		const n = new cr(e);
		return t = t.filter((r) => (n.findLastMonotonous((s) => s.original.startLineNumber < r.original.endLineNumberExclusive) || new Oe(new O(1, 1), new O(1, 1))) !== ot(e, (s) => s.modified.startLineNumber < r.modified.endLineNumberExclusive)), t;
	}
	function y1(e, t, n) {
		let r = n;
		return r = L1(e, t, r), r = L1(e, t, r), r = n0(e, t, r), r;
	}
	function L1(e, t, n) {
		if (n.length === 0) return n;
		const r = [];
		r.push(n[0]);
		for (let i = 1; i < n.length; i++) {
			const o = r[r.length - 1];
			let l = n[i];
			if (l.seq1Range.isEmpty || l.seq2Range.isEmpty) {
				const u = l.seq1Range.start - o.seq1Range.endExclusive;
				let c;
				for (c = 1; c <= u && !(e.getElement(l.seq1Range.start - c) !== e.getElement(l.seq1Range.endExclusive - c) || t.getElement(l.seq2Range.start - c) !== t.getElement(l.seq2Range.endExclusive - c)); c++);
				if (c--, c === u) {
					r[r.length - 1] = new he(new V(o.seq1Range.start, l.seq1Range.endExclusive - u), new V(o.seq2Range.start, l.seq2Range.endExclusive - u));
					continue;
				}
				l = l.delta(-c);
			}
			r.push(l);
		}
		const s = [];
		for (let i = 0; i < r.length - 1; i++) {
			const o = r[i + 1];
			let l = r[i];
			if (l.seq1Range.isEmpty || l.seq2Range.isEmpty) {
				const u = o.seq1Range.start - l.seq1Range.endExclusive;
				let c;
				for (c = 0; c < u && !(!e.isStronglyEqual(l.seq1Range.start + c, l.seq1Range.endExclusive + c) || !t.isStronglyEqual(l.seq2Range.start + c, l.seq2Range.endExclusive + c)); c++);
				if (c === u) {
					r[i + 1] = new he(new V(l.seq1Range.start + u, o.seq1Range.endExclusive), new V(l.seq2Range.start + u, o.seq2Range.endExclusive));
					continue;
				}
				c > 0 && (l = l.delta(c));
			}
			s.push(l);
		}
		return r.length > 0 && s.push(r[r.length - 1]), s;
	}
	function n0(e, t, n) {
		if (!e.getBoundaryScore || !t.getBoundaryScore) return n;
		for (let r = 0; r < n.length; r++) {
			const s = r > 0 ? n[r - 1] : void 0, i = n[r], o = r + 1 < n.length ? n[r + 1] : void 0, l = new V(s ? s.seq1Range.endExclusive + 1 : 0, o ? o.seq1Range.start - 1 : e.length), u = new V(s ? s.seq2Range.endExclusive + 1 : 0, o ? o.seq2Range.start - 1 : t.length);
			i.seq1Range.isEmpty ? n[r] = _1(i, e, t, l, u) : i.seq2Range.isEmpty && (n[r] = _1(i.swap(), t, e, u, l).swap());
		}
		return n;
	}
	function _1(e, t, n, r, s) {
		let o = 1;
		for (; e.seq1Range.start - o >= r.start && e.seq2Range.start - o >= s.start && n.isStronglyEqual(e.seq2Range.start - o, e.seq2Range.endExclusive - o) && o < 100;) o++;
		o--;
		let l = 0;
		for (; e.seq1Range.start + l < r.endExclusive && e.seq2Range.endExclusive + l < s.endExclusive && n.isStronglyEqual(e.seq2Range.start + l, e.seq2Range.endExclusive + l) && l < 100;) l++;
		if (o === 0 && l === 0) return e;
		let u = 0, c = -1;
		for (let h = -o; h <= l; h++) {
			const m = e.seq2Range.start + h, g = e.seq2Range.endExclusive + h, f = e.seq1Range.start + h, d = t.getBoundaryScore(f) + n.getBoundaryScore(m) + n.getBoundaryScore(g);
			d > c && (c = d, u = h);
		}
		return e.delta(u);
	}
	function r0(e, t, n) {
		const r = [];
		for (const s of n) {
			const i = r[r.length - 1];
			if (!i) {
				r.push(s);
				continue;
			}
			s.seq1Range.start - i.seq1Range.endExclusive <= 2 || s.seq2Range.start - i.seq2Range.endExclusive <= 2 ? r[r.length - 1] = new he(i.seq1Range.join(s.seq1Range), i.seq2Range.join(s.seq2Range)) : r.push(s);
		}
		return r;
	}
	function N1(e, t, n, r, s = !1) {
		const i = he.invert(n, e.length), o = [];
		let l = new De(0, 0);
		function u(c, h) {
			if (c.offset1 < l.offset1 || c.offset2 < l.offset2) return;
			const m = r(e, c.offset1), g = r(t, c.offset2);
			if (!m || !g) return;
			let f = new he(m, g);
			const d = f.intersect(h);
			let p = d.seq1Range.length, y = d.seq2Range.length;
			for (; i.length > 0;) {
				const v = i[0];
				if (!(v.seq1Range.intersects(f.seq1Range) || v.seq2Range.intersects(f.seq2Range))) break;
				const L = new he(r(e, v.seq1Range.start), r(t, v.seq2Range.start)), b = L.intersect(v);
				if (p += b.seq1Range.length, y += b.seq2Range.length, f = f.join(L), f.seq1Range.endExclusive >= v.seq1Range.endExclusive) i.shift();
				else break;
			}
			(s && p + y < f.seq1Range.length + f.seq2Range.length || p + y < (f.seq1Range.length + f.seq2Range.length) * 2 / 3) && o.push(f), l = f.getEndExclusives();
		}
		for (; i.length > 0;) {
			const c = i.shift();
			c.seq1Range.isEmpty || (u(c.getStarts(), c), u(c.getEndExclusives().delta(-1), c));
		}
		return s0(n, o);
	}
	function s0(e, t) {
		const n = [];
		for (; e.length > 0 || t.length > 0;) {
			const r = e[0], s = t[0];
			let i;
			r && (!s || r.seq1Range.start < s.seq1Range.start) ? i = e.shift() : i = t.shift(), n.length > 0 && n[n.length - 1].seq1Range.endExclusive >= i.seq1Range.start ? n[n.length - 1] = n[n.length - 1].join(i) : n.push(i);
		}
		return n;
	}
	function i0(e, t, n) {
		let r = n;
		if (r.length === 0) return r;
		let s = 0, i;
		do {
			i = !1;
			const l = [r[0]];
			for (let u = 1; u < r.length; u++) {
				let m = function(g, f) {
					const d = new V(h.seq1Range.endExclusive, c.seq1Range.start);
					return e.getText(d).replace(/\s/g, "").length <= 4 && (g.seq1Range.length + g.seq2Range.length > 5 || f.seq1Range.length + f.seq2Range.length > 5);
				};
				const c = r[u], h = l[l.length - 1];
				m(h, c) ? (i = !0, l[l.length - 1] = l[l.length - 1].join(c)) : l.push(c);
			}
			r = l;
		} while (s++ < 10 && i);
		return r;
	}
	function a0(e, t, n) {
		let r = n;
		if (r.length === 0) return r;
		let s = 0, i;
		do {
			i = !1;
			const u = [r[0]];
			for (let c = 1; c < r.length; c++) {
				let g = function(f, d) {
					const p = new V(m.seq1Range.endExclusive, h.seq1Range.start);
					if (e.countLinesIn(p) > 5 || p.length > 500) return !1;
					const y = e.getText(p).trim();
					if (y.length > 20 || y.split(/\r\n|\r|\n/).length > 1) return !1;
					const v = e.countLinesIn(f.seq1Range), L = f.seq1Range.length, b = t.countLinesIn(f.seq2Range), x = f.seq2Range.length, N = e.countLinesIn(d.seq1Range), R = d.seq1Range.length, _ = t.countLinesIn(d.seq2Range), S = d.seq2Range.length, M = 130;
					function $(A) {
						return Math.min(A, M);
					}
					return Math.pow(Math.pow($(v * 40 + L), 1.5) + Math.pow($(b * 40 + x), 1.5), 1.5) + Math.pow(Math.pow($(N * 40 + R), 1.5) + Math.pow($(_ * 40 + S), 1.5), 1.5) > (M ** 1.5) ** 1.5 * 1.3;
				};
				const h = r[c], m = u[u.length - 1];
				g(m, h) ? (i = !0, u[u.length - 1] = u[u.length - 1].join(h)) : u.push(h);
			}
			r = u;
		} while (s++ < 10 && i);
		const o = [];
		return kl(r, (u, c, h) => {
			let m = c;
			function g(L) {
				return L.length > 0 && L.trim().length <= 3 && c.seq1Range.length + c.seq2Range.length > 100;
			}
			const f = e.extendToFullLines(c.seq1Range), d = e.getText(new V(f.start, c.seq1Range.start));
			g(d) && (m = m.deltaStart(-d.length));
			const p = e.getText(new V(c.seq1Range.endExclusive, f.endExclusive));
			g(p) && (m = m.deltaEnd(p.length));
			const y = he.fromOffsetPairs(u ? u.getEndExclusives() : De.zero, h ? h.getStarts() : De.max), v = m.intersect(y);
			o.length > 0 && v.getStarts().equals(o[o.length - 1].getEndExclusives()) ? o[o.length - 1] = o[o.length - 1].join(v) : o.push(v);
		}), o;
	}
	var R1 = class {
		constructor(e, t) {
			this.trimmedHash = e, this.lines = t;
		}
		getElement(e) {
			return this.trimmedHash[e];
		}
		get length() {
			return this.trimmedHash.length;
		}
		getBoundaryScore(e) {
			return 1e3 - ((e === 0 ? 0 : S1(this.lines[e - 1])) + (e === this.lines.length ? 0 : S1(this.lines[e])));
		}
		getText(e) {
			return this.lines.slice(e.start, e.endExclusive).join(`
`);
		}
		isStronglyEqual(e, t) {
			return this.lines[e] === this.lines[t];
		}
	};
	function S1(e) {
		let t = 0;
		for (; t < e.length && (e.charCodeAt(t) === 32 || e.charCodeAt(t) === 9);) t++;
		return t;
	}
	var o0 = class {
		constructor() {
			this.dynamicProgrammingDiffing = new jl(), this.myersDiffingAlgorithm = new g1();
		}
		computeDiff(e, t, n) {
			return this._computeDiff(e, t, n);
		}
		_computeDiff(e, t, n, r) {
			if (e.length <= 1 && Cl(e, t, (N, R) => N === R)) return new Tt([], [], !1);
			if (e.length === 1 && e[0].length === 0 || t.length === 1 && t[0].length === 0) {
				const N = new we(new B(1, 1, e.length, e[e.length - 1].length + 1), new B(1, 1, t.length, t[t.length - 1].length + 1));
				return r?.push(N), new Tt([new mt(new O(1, e.length + 1), new O(1, t.length + 1), [N])], [], !1);
			}
			const s = n.maxComputationTimeMs === 0 ? gn.instance : new Ol(n.maxComputationTimeMs), i = !n.ignoreTrimWhitespace, o = /* @__PURE__ */ new Map();
			function l(N) {
				let R = o.get(N);
				return R === void 0 && (R = o.size, o.set(N, R)), R;
			}
			const u = e.map((N) => l(N.trim())), c = t.map((N) => l(N.trim())), h = new R1(u, e), m = new R1(c, t), g = h.length + m.length < 1700 ? this.dynamicProgrammingDiffing.compute(h, m, s, (N, R) => e[N] === t[R] ? t[R].length === 0 ? .1 : 1 + Math.log(1 + t[R].length) : .99) : this.myersDiffingAlgorithm.compute(h, m, s);
			let f = g.diffs, d = g.hitTimeout;
			f = y1(h, m, f), f = i0(h, m, f);
			const p = [], y = (N) => {
				if (i) for (let R = 0; R < N; R++) {
					const _ = v + R, S = L + R;
					if (e[_] !== t[S]) {
						const M = this.refineDiff(e, t, new he(new V(_, _ + 1), new V(S, S + 1)), s, i, n, r);
						for (const $ of M.mappings) p.push($);
						M.hitTimeout && (d = !0);
					}
				}
			};
			let v = 0, L = 0;
			for (const N of f) {
				Rt(() => N.seq1Range.start - v === N.seq2Range.start - L), y(N.seq1Range.start - v), v = N.seq1Range.endExclusive, L = N.seq2Range.endExclusive;
				const R = this.refineDiff(e, t, N, s, i, n, r);
				R.hitTimeout && (d = !0);
				for (const _ of R.mappings) p.push(_);
			}
			y(e.length - v);
			const b = mn(p, new ct(e), new ct(t));
			let x = [];
			return n.computeMoves && (x = this.computeMoves(b, e, t, u, c, s, i, n)), Rt(() => {
				function N(_, S) {
					if (_.lineNumber < 1 || _.lineNumber > S.length) return !1;
					const M = S[_.lineNumber - 1];
					return !(_.column < 1 || _.column > M.length + 1);
				}
				function R(_, S) {
					return !(_.startLineNumber < 1 || _.startLineNumber > S.length + 1 || _.endLineNumberExclusive < 1 || _.endLineNumberExclusive > S.length + 1);
				}
				for (const _ of b) {
					if (!_.innerChanges) return !1;
					for (const S of _.innerChanges) if (!(N(S.modifiedRange.getStartPosition(), t) && N(S.modifiedRange.getEndPosition(), t) && N(S.originalRange.getStartPosition(), e) && N(S.originalRange.getEndPosition(), e))) return !1;
					if (!R(_.modified, t) || !R(_.original, e)) return !1;
				}
				return !0;
			}), new Tt(b, x, d);
		}
		computeMoves(e, t, n, r, s, i, o, l) {
			return Yl(e, t, n, r, s, i).map((u) => new n1(u, mn(this.refineDiff(t, n, new he(u.original.toOffsetRange(), u.modified.toOffsetRange()), i, o, l).mappings, new ct(t), new ct(n), !0)));
		}
		refineDiff(e, t, n, r, s, i, o) {
			const l = l0(n).toRangeMapping2(e, t), u = new dn(e, l.originalRange, s), c = new dn(t, l.modifiedRange, s), h = u.length + c.length < 500, m = h ? this.dynamicProgrammingDiffing.compute(u, c, r) : this.myersDiffingAlgorithm.compute(u, c, r);
			let g = m.hitTimeout;
			if (o) {
				const d = h && !g ? this.myersDiffingAlgorithm.compute(u, c, r) : m;
				g || (g = d.hitTimeout);
				for (const p of d.diffs) o.push(new we(u.translateRange(p.seq1Range), c.translateRange(p.seq2Range)));
			}
			let f = m.diffs;
			return f = y1(u, c, f), f = N1(u, c, f, (d, p) => d.findWordContaining(p)), i.extendToSubwords && (f = N1(u, c, f, (d, p) => d.findSubWordContaining(p), !0)), f = r0(u, c, f), f = a0(u, c, f), {
				mappings: f.map((d) => new we(u.translateRange(d.seq1Range), c.translateRange(d.seq2Range))),
				hitTimeout: g
			};
		}
	};
	function l0(e) {
		return new Oe(new O(e.seq1Range.start + 1, e.seq1Range.endExclusive + 1), new O(e.seq2Range.start + 1, e.seq2Range.endExclusive + 1));
	}
	var u0 = class {
		constructor(e) {
			this.replacements = e;
			let t = -1;
			for (const n of e) {
				if (!(n.replaceRange.start >= t)) throw new K(`Edits must be disjoint and sorted. Found ${n} after ${t}`);
				t = n.replaceRange.endExclusive;
			}
		}
		toString() {
			return `[${this.replacements.map((e) => e.toString()).join(", ")}]`;
		}
		normalize() {
			const e = [];
			let t;
			for (const n of this.replacements) if (!(n.getNewLength() === 0 && n.replaceRange.length === 0)) {
				if (t && t.replaceRange.endExclusive === n.replaceRange.start) {
					const r = t.tryJoinTouching(n);
					if (r) {
						t = r;
						continue;
					}
				}
				t && e.push(t), t = n;
			}
			return t && e.push(t), this._createNew(e);
		}
		compose(e) {
			const t = this.normalize(), n = e.normalize();
			if (t.isEmpty()) return n;
			if (n.isEmpty()) return t;
			const r = [...t.replacements], s = [];
			let i = 0;
			for (const o of n.replacements) {
				for (;;) {
					const h = r[0];
					if (!h || h.replaceRange.start + i + h.getNewLength() >= o.replaceRange.start) break;
					r.shift(), s.push(h), i += h.getNewLength() - h.replaceRange.length;
				}
				const l = i;
				let u, c;
				for (;;) {
					const h = r[0];
					if (!h || h.replaceRange.start + i > o.replaceRange.endExclusive) break;
					u || (u = h), c = h, r.shift(), i += h.getNewLength() - h.replaceRange.length;
				}
				if (!u) s.push(o.delta(-i));
				else {
					const h = Math.min(u.replaceRange.start, o.replaceRange.start - l), m = o.replaceRange.start - (u.replaceRange.start + l);
					if (m > 0) {
						const p = u.slice(V.emptyAt(h), new V(0, m));
						s.push(p);
					}
					if (!c) throw new K("Invariant violation: lastIntersecting is undefined");
					const g = c.replaceRange.endExclusive + i - o.replaceRange.endExclusive;
					if (g > 0) {
						const p = c.slice(V.ofStartAndLength(c.replaceRange.endExclusive, 0), new V(c.getNewLength() - g, c.getNewLength()));
						r.unshift(p), i -= p.getNewLength() - p.replaceRange.length;
					}
					const f = new V(h, o.replaceRange.endExclusive - i), d = o.slice(f, new V(0, o.getNewLength()));
					s.push(d);
				}
			}
			for (;;) {
				const o = r.shift();
				if (!o) break;
				s.push(o);
			}
			return this._createNew(s).normalize();
		}
		getNewRanges() {
			const e = [];
			let t = 0;
			for (const n of this.replacements) e.push(V.ofStartAndLength(n.replaceRange.start + t, n.getNewLength())), t += n.getLengthDelta();
			return e;
		}
		isEmpty() {
			return this.replacements.length === 0;
		}
		applyToOffsetOrUndefined(e) {
			let t = 0;
			for (const n of this.replacements) if (n.replaceRange.start <= e) {
				if (e < n.replaceRange.endExclusive) return;
				t += n.getNewLength() - n.replaceRange.length;
			} else break;
			return e + t;
		}
	}, c0 = class {
		constructor(e) {
			this.replaceRange = e;
		}
		delta(e) {
			return this.slice(this.replaceRange.delta(e), new V(0, this.getNewLength()));
		}
		getLengthDelta() {
			return this.getNewLength() - this.replaceRange.length;
		}
		toString() {
			return `{ ${this.replaceRange.toString()} -> ${this.getNewLength()} }`;
		}
		get isEmpty() {
			return this.getNewLength() === 0 && this.replaceRange.length === 0;
		}
		getRangeAfterReplace() {
			return new V(this.replaceRange.start, this.replaceRange.start + this.getNewLength());
		}
	}, vr, h0 = class extends u0 {
		apply(e) {
			const t = [];
			let n = 0;
			for (const r of this.replacements) t.push(e.substring(n, r.replaceRange.start)), t.push(r.newText), n = r.replaceRange.endExclusive;
			return t.push(e.substring(n)), t.join("");
		}
		removeCommonSuffixPrefix(e) {
			const t = [];
			for (const n of this.replacements) {
				const r = n.removeCommonSuffixPrefix(e);
				r.isEmpty || t.push(r);
			}
			return new yr(t);
		}
	}, m0 = class extends c0 {
		constructor(e, t) {
			super(e), this.newText = t;
		}
		getNewLength() {
			return this.newText.length;
		}
		toString() {
			return `${this.replaceRange} -> ${JSON.stringify(this.newText)}`;
		}
		replace(e) {
			return e.substring(0, this.replaceRange.start) + this.newText + e.substring(this.replaceRange.endExclusive);
		}
		removeCommonSuffixPrefix(e) {
			const t = e.substring(this.replaceRange.start, this.replaceRange.endExclusive), n = Vn(t, this.newText), r = Math.min(t.length - n, this.newText.length - n, $n(t, this.newText));
			return new Lr(new V(this.replaceRange.start + n, this.replaceRange.endExclusive - r), this.newText.substring(n, this.newText.length - r));
		}
		removeCommonSuffixAndPrefix(e) {
			return this.removeCommonSuffix(e).removeCommonPrefix(e);
		}
		removeCommonPrefix(e) {
			const t = Vn(this.replaceRange.substring(e), this.newText);
			return t === 0 ? this : this.slice(this.replaceRange.deltaStart(t), new V(t, this.newText.length));
		}
		removeCommonSuffix(e) {
			const t = $n(this.replaceRange.substring(e), this.newText);
			return t === 0 ? this : this.slice(this.replaceRange.deltaEnd(-t), new V(0, this.newText.length - t));
		}
		toJson() {
			return {
				txt: this.newText,
				pos: this.replaceRange.start,
				len: this.replaceRange.length
			};
		}
	}, yr = class Sn extends h0 {
		static replace(t, n) {
			return new Sn([new Lr(t, n)]);
		}
		static compose(t) {
			if (t.length === 0) return Sn.empty;
			let n = t[0];
			for (let r = 1; r < t.length; r++) n = n.compose(t[r]);
			return n;
		}
		constructor(t) {
			super(t);
		}
		_createNew(t) {
			return new Sn(t);
		}
	};
	vr = yr, vr.empty = new vr([]);
	var Lr = class Gt extends m0 {
		static insert(t, n) {
			return new Gt(V.emptyAt(t), n);
		}
		static replace(t, n) {
			return new Gt(t, n);
		}
		equals(t) {
			return this.replaceRange.equals(t.replaceRange) && this.newText === t.newText;
		}
		tryJoinTouching(t) {
			return new Gt(this.replaceRange.joinRightTouching(t.replaceRange), this.newText + t.newText);
		}
		slice(t, n) {
			return new Gt(t, n ? n.substring(this.newText) : this.newText);
		}
	};
	ql({
		StringEdit: yr,
		StringReplacement: Lr,
		TextReplacement: Dt,
		TextEdit: l1,
		TextLength: ze
	});
	function Ft(e) {
		"@babel/helpers - typeof";
		return Ft = typeof Symbol == "function" && typeof Symbol.iterator == "symbol" ? function(t) {
			return typeof t;
		} : function(t) {
			return t && typeof Symbol == "function" && t.constructor === Symbol && t !== Symbol.prototype ? "symbol" : typeof t;
		}, Ft(e);
	}
	function f0(e, t) {
		if (Ft(e) != "object" || !e) return e;
		var n = e[Symbol.toPrimitive];
		if (n !== void 0) {
			var r = n.call(e, t || "default");
			if (Ft(r) != "object") return r;
			throw new TypeError("@@toPrimitive must return a primitive value.");
		}
		return (t === "string" ? String : Number)(e);
	}
	function g0(e) {
		var t = f0(e, "string");
		return Ft(t) == "symbol" ? t : t + "";
	}
	function C(e, t, n) {
		return (t = g0(t)) in e ? Object.defineProperty(e, t, {
			value: n,
			enumerable: !0,
			configurable: !0,
			writable: !0
		}) : e[t] = n, e;
	}
	var x1, _r, H = class Be {
		static ofLength(t) {
			return new Be(0, t);
		}
		static ofStartAndLength(t, n) {
			return new Be(t, t + n);
		}
		constructor(t, n) {
			if (C(this, "start", void 0), C(this, "endExclusive", void 0), this.start = t, this.endExclusive = n, t > n) throw new Error(`Invalid range: [${t}, ${n})`);
		}
		get isEmpty() {
			return this.start === this.endExclusive;
		}
		get length() {
			return this.endExclusive - this.start;
		}
		delta(t) {
			return new Be(this.start + t, this.endExclusive + t);
		}
		deltaStart(t) {
			return new Be(this.start + t, this.endExclusive);
		}
		deltaEnd(t) {
			return new Be(this.start, this.endExclusive + t);
		}
		equals(t) {
			return this.start === t.start && this.endExclusive === t.endExclusive;
		}
		containsRange(t) {
			return this.start <= t.start && t.endExclusive <= this.endExclusive;
		}
		contains(t) {
			return this.start <= t && t < this.endExclusive;
		}
		join(t) {
			return new Be(Math.min(this.start, t.start), Math.max(this.endExclusive, t.endExclusive));
		}
		intersect(t) {
			const n = Math.max(this.start, t.start), r = Math.min(this.endExclusive, t.endExclusive);
			if (n <= r) return new Be(n, r);
		}
		intersects(t) {
			return Math.max(this.start, t.start) < Math.min(this.endExclusive, t.endExclusive);
		}
		intersectsOrTouches(t) {
			return Math.max(this.start, t.start) <= Math.min(this.endExclusive, t.endExclusive);
		}
		slice(t) {
			return t.slice(this.start, this.endExclusive);
		}
		toString() {
			return `[${this.start}, ${this.endExclusive})`;
		}
	}, qt = class {
		isValid() {
			return !0;
		}
	};
	x1 = qt, C(qt, "instance", new x1());
	var d0 = class {
		constructor(e) {
			if (C(this, "timeout", void 0), C(this, "startTime", Date.now()), C(this, "valid", !0), this.timeout = e, e <= 0) throw new Error("timeout must be positive");
		}
		isValid() {
			return !(Date.now() - this.startTime < this.timeout) && this.valid && (this.valid = !1), this.valid;
		}
	}, Ne = class _a {
		constructor(t, n) {
			C(this, "offset1", void 0), C(this, "offset2", void 0), this.offset1 = t, this.offset2 = n;
		}
		toString() {
			return `${this.offset1} <-> ${this.offset2}`;
		}
		delta(t) {
			return t === 0 ? this : new _a(this.offset1 + t, this.offset2 + t);
		}
		equals(t) {
			return this.offset1 === t.offset1 && this.offset2 === t.offset2;
		}
	};
	_r = Ne, C(Ne, "zero", new _r(0, 0)), C(Ne, "max", new _r(Number.MAX_SAFE_INTEGER, Number.MAX_SAFE_INTEGER));
	var me = class Te {
		static invert(t, n) {
			const r = [];
			return p0(t, (s, i) => {
				r.push(Te.fromOffsetPairs(s ? s.getEndExclusives() : Ne.zero, i ? i.getStarts() : new Ne(n, (s ? s.seq2Range.endExclusive - s.seq1Range.endExclusive : 0) + n)));
			}), r;
		}
		static fromOffsetPairs(t, n) {
			return new Te(new H(t.offset1, n.offset1), new H(t.offset2, n.offset2));
		}
		static assertSorted(t) {
			let n;
			for (const r of t) {
				if (n && !(n.seq1Range.endExclusive <= r.seq1Range.start && n.seq2Range.endExclusive <= r.seq2Range.start)) throw new Error("Sequence diffs must be sorted");
				n = r;
			}
		}
		constructor(t, n) {
			C(this, "seq1Range", void 0), C(this, "seq2Range", void 0), this.seq1Range = t, this.seq2Range = n;
		}
		swap() {
			return new Te(this.seq2Range, this.seq1Range);
		}
		toString() {
			return `${this.seq1Range} <-> ${this.seq2Range}`;
		}
		join(t) {
			return new Te(this.seq1Range.join(t.seq1Range), this.seq2Range.join(t.seq2Range));
		}
		delta(t) {
			return t === 0 ? this : new Te(this.seq1Range.delta(t), this.seq2Range.delta(t));
		}
		deltaStart(t) {
			return t === 0 ? this : new Te(this.seq1Range.deltaStart(t), this.seq2Range.deltaStart(t));
		}
		deltaEnd(t) {
			return t === 0 ? this : new Te(this.seq1Range.deltaEnd(t), this.seq2Range.deltaEnd(t));
		}
		intersectsOrTouches(t) {
			return this.seq1Range.intersectsOrTouches(t.seq1Range) || this.seq2Range.intersectsOrTouches(t.seq2Range);
		}
		intersect(t) {
			const n = this.seq1Range.intersect(t.seq1Range), r = this.seq2Range.intersect(t.seq2Range);
			if (!(!n || !r)) return new Te(n, r);
		}
		getStarts() {
			return new Ne(this.seq1Range.start, this.seq2Range.start);
		}
		getEndExclusives() {
			return new Ne(this.seq1Range.endExclusive, this.seq2Range.endExclusive);
		}
	}, dt = class zr {
		static trivial(t, n) {
			return new zr([new me(H.ofLength(t.length), H.ofLength(n.length))], !1);
		}
		static trivialTimedOut(t, n) {
			return new zr([new me(H.ofLength(t.length), H.ofLength(n.length))], !0);
		}
		constructor(t, n) {
			C(this, "diffs", void 0), C(this, "hitTimeout", void 0), this.diffs = t, this.hitTimeout = n;
		}
	};
	function p0(e, t) {
		let n;
		for (const r of e) t(n, r), n = r;
		t(n, void 0);
	}
	var Nr = class {
		constructor(e, t) {
			C(this, "width", void 0), C(this, "height", void 0), C(this, "array", []), this.width = e, this.height = t, this.array = new Array(e * t);
		}
		get(e, t) {
			return this.array[e + t * this.width];
		}
		set(e, t, n) {
			this.array[e + t * this.width] = n;
		}
	}, w0 = class {
		compute(e, t, n = qt.instance, r) {
			if (e.length === 0 || t.length === 0) return dt.trivial(e, t);
			const s = new Nr(e.length, t.length), i = new Nr(e.length, t.length), o = new Nr(e.length, t.length);
			for (let f = 0; f < e.length; f++) for (let d = 0; d < t.length; d++) {
				if (!n.isValid()) return dt.trivialTimedOut(e, t);
				const p = f === 0 ? 0 : s.get(f - 1, d), y = d === 0 ? 0 : s.get(f, d - 1);
				let v;
				e.getElement(f) === t.getElement(d) ? (f === 0 || d === 0 ? v = 0 : v = s.get(f - 1, d - 1), f > 0 && d > 0 && i.get(f - 1, d - 1) === 3 && (v += o.get(f - 1, d - 1)), v += r ? r(f, d) : 1) : v = -1;
				const L = Math.max(p, y, v);
				if (L === v) {
					const b = f > 0 && d > 0 ? o.get(f - 1, d - 1) : 0;
					o.set(f, d, b + 1), i.set(f, d, 3);
				} else L === p ? (o.set(f, d, 0), i.set(f, d, 1)) : L === y && (o.set(f, d, 0), i.set(f, d, 2));
				s.set(f, d, L);
			}
			const l = [];
			let u = e.length, c = t.length;
			function h(f, d) {
				(f + 1 !== u || d + 1 !== c) && l.push(new me(new H(f + 1, u), new H(d + 1, c))), u = f, c = d;
			}
			let m = e.length - 1, g = t.length - 1;
			for (; m >= 0 && g >= 0;) i.get(m, g) === 3 ? (h(m, g), m--, g--) : i.get(m, g) === 1 ? m-- : g--;
			return h(-1, -1), l.reverse(), new dt(l, !1);
		}
	}, E1 = class {
		compute(e, t, n = qt.instance) {
			if (e.length === 0 || t.length === 0) return dt.trivial(e, t);
			const r = e, s = t;
			function i(d, p) {
				for (; d < r.length && p < s.length && r.getElement(d) === s.getElement(p);) d++, p++;
				return d;
			}
			let o = 0;
			const l = new b0();
			l.set(0, i(0, 0));
			const u = new v0();
			u.set(0, l.get(0) === 0 ? null : new C1(null, 0, 0, l.get(0)));
			let c = 0;
			e: for (;;) {
				if (o++, !n.isValid()) return dt.trivialTimedOut(r, s);
				const d = -Math.min(o, s.length + o % 2), p = Math.min(o, r.length + o % 2);
				for (c = d; c <= p; c += 2) {
					const y = c === p ? -1 : l.get(c + 1), v = c === d ? -1 : l.get(c - 1) + 1, L = Math.min(Math.max(y, v), r.length), b = L - c;
					if (L > r.length || b > s.length) continue;
					const x = i(L, b);
					l.set(c, x);
					const N = L === y ? u.get(c + 1) : u.get(c - 1);
					if (u.set(c, x !== L ? new C1(N, L, b, x - L) : N), l.get(c) === r.length && l.get(c) - c === s.length) break e;
				}
			}
			let h = u.get(c);
			const m = [];
			let g = r.length, f = s.length;
			for (;;) {
				const d = h ? h.x + h.length : 0, p = h ? h.y + h.length : 0;
				if ((d !== g || p !== f) && m.push(new me(new H(d, g), new H(p, f))), !h) break;
				g = h.x, f = h.y, h = h.prev;
			}
			return m.reverse(), new dt(m, !1);
		}
	}, C1 = class {
		constructor(e, t, n, r) {
			C(this, "prev", void 0), C(this, "x", void 0), C(this, "y", void 0), C(this, "length", void 0), this.prev = e, this.x = t, this.y = n, this.length = r;
		}
	}, b0 = class {
		constructor() {
			C(this, "positiveArr", /* @__PURE__ */ new Int32Array(10)), C(this, "negativeArr", /* @__PURE__ */ new Int32Array(10));
		}
		get(e) {
			return e < 0 ? (e = -e - 1, this.negativeArr[e]) : this.positiveArr[e];
		}
		set(e, t) {
			if (e < 0) {
				if (e = -e - 1, e >= this.negativeArr.length) {
					const n = this.negativeArr;
					this.negativeArr = new Int32Array(n.length * 2), this.negativeArr.set(n);
				}
				this.negativeArr[e] = t;
			} else {
				if (e >= this.positiveArr.length) {
					const n = this.positiveArr;
					this.positiveArr = new Int32Array(n.length * 2), this.positiveArr.set(n);
				}
				this.positiveArr[e] = t;
			}
		}
	}, v0 = class {
		constructor() {
			C(this, "positiveArr", []), C(this, "negativeArr", []);
		}
		get(e) {
			return e < 0 ? (e = -e - 1, this.negativeArr[e]) : this.positiveArr[e];
		}
		set(e, t) {
			e < 0 ? (e = -e - 1, this.negativeArr[e] = t) : this.positiveArr[e] = t;
		}
	};
	function A1(e, t, n) {
		let r = n;
		return r = M1(e, t, r), r = M1(e, t, r), r = y0(e, t, r), r;
	}
	function M1(e, t, n) {
		if (n.length === 0) return n;
		const r = [];
		r.push(n[0]);
		for (let i = 1; i < n.length; i++) {
			const o = r[r.length - 1];
			let l = n[i];
			if (l.seq1Range.isEmpty || l.seq2Range.isEmpty) {
				const u = l.seq1Range.start - o.seq1Range.endExclusive;
				let c;
				for (c = 1; c <= u && !(e.getElement(l.seq1Range.start - c) !== e.getElement(l.seq1Range.endExclusive - c) || t.getElement(l.seq2Range.start - c) !== t.getElement(l.seq2Range.endExclusive - c)); c++);
				if (c--, c === u) {
					r[r.length - 1] = new me(new H(o.seq1Range.start, l.seq1Range.endExclusive - u), new H(o.seq2Range.start, l.seq2Range.endExclusive - u));
					continue;
				}
				l = l.delta(-c);
			}
			r.push(l);
		}
		const s = [];
		for (let i = 0; i < r.length - 1; i++) {
			const o = r[i + 1];
			let l = r[i];
			if (l.seq1Range.isEmpty || l.seq2Range.isEmpty) {
				const u = o.seq1Range.start - l.seq1Range.endExclusive;
				let c;
				for (c = 0; c < u && !(!e.isStronglyEqual(l.seq1Range.start + c, l.seq1Range.endExclusive + c) || !t.isStronglyEqual(l.seq2Range.start + c, l.seq2Range.endExclusive + c)); c++);
				if (c === u) {
					r[i + 1] = new me(new H(l.seq1Range.start + u, o.seq1Range.endExclusive), new H(l.seq2Range.start + u, o.seq2Range.endExclusive));
					continue;
				}
				c > 0 && (l = l.delta(c));
			}
			s.push(l);
		}
		return r.length > 0 && s.push(r[r.length - 1]), s;
	}
	function y0(e, t, n) {
		if (!e.getBoundaryScore || !t.getBoundaryScore) return n;
		for (let r = 0; r < n.length; r++) {
			const s = r > 0 ? n[r - 1] : void 0, i = n[r], o = r + 1 < n.length ? n[r + 1] : void 0, l = new H(s ? s.seq1Range.endExclusive + 1 : 0, o ? o.seq1Range.start - 1 : e.length), u = new H(s ? s.seq2Range.endExclusive + 1 : 0, o ? o.seq2Range.start - 1 : t.length);
			i.seq1Range.isEmpty ? n[r] = k1(i, e, t, l, u) : i.seq2Range.isEmpty && (n[r] = k1(i.swap(), t, e, u, l).swap());
		}
		return n;
	}
	function k1(e, t, n, r, s) {
		let o = 1;
		for (; e.seq1Range.start - o >= r.start && e.seq2Range.start - o >= s.start && n.isStronglyEqual(e.seq2Range.start - o, e.seq2Range.endExclusive - o) && o < 100;) o++;
		o--;
		let l = 0;
		for (; e.seq1Range.start + l < r.endExclusive && e.seq2Range.endExclusive + l < s.endExclusive && n.isStronglyEqual(e.seq2Range.start + l, e.seq2Range.endExclusive + l) && l < 100;) l++;
		if (o === 0 && l === 0) return e;
		let u = 0, c = -1;
		for (let h = -o; h <= l; h++) {
			const m = e.seq2Range.start + h, g = e.seq2Range.endExclusive + h, f = e.seq1Range.start + h, d = t.getBoundaryScore(f) + n.getBoundaryScore(m) + n.getBoundaryScore(g);
			d > c && (c = d, u = h);
		}
		return e.delta(u);
	}
	function L0(e, t, n) {
		const r = [];
		for (const s of n) {
			const i = r[r.length - 1];
			if (!i) {
				r.push(s);
				continue;
			}
			s.seq1Range.start - i.seq1Range.endExclusive <= 2 || s.seq2Range.start - i.seq2Range.endExclusive <= 2 ? r[r.length - 1] = new me(i.seq1Range.join(s.seq1Range), i.seq2Range.join(s.seq2Range)) : r.push(s);
		}
		return r;
	}
	function T1(e, t, n, r, s = !1) {
		const i = me.invert(n, e.length), o = [];
		let l = new Ne(0, 0);
		function u(c, h) {
			if (c.offset1 < l.offset1 || c.offset2 < l.offset2) return;
			const m = r(e, c.offset1), g = r(t, c.offset2);
			if (!m || !g) return;
			let f = new me(m, g);
			const d = f.intersect(h);
			let p = d.seq1Range.length, y = d.seq2Range.length;
			for (; i.length > 0;) {
				const v = i[0];
				if (!(v.seq1Range.intersects(f.seq1Range) || v.seq2Range.intersects(f.seq2Range))) break;
				const x = new me(r(e, v.seq1Range.start), r(t, v.seq2Range.start)), N = x.intersect(v);
				if (p += N.seq1Range.length, y += N.seq2Range.length, f = f.join(x), f.seq1Range.endExclusive >= v.seq1Range.endExclusive) i.shift();
				else break;
			}
			(s && p + y < f.seq1Range.length + f.seq2Range.length || p + y < (f.seq1Range.length + f.seq2Range.length) * 2 / 3) && o.push(f), l = f.getEndExclusives();
		}
		for (; i.length > 0;) {
			const c = i.shift();
			c.seq1Range.isEmpty || (u(c.getStarts(), c), u(c.getEndExclusives().delta(-1), c));
		}
		return _0(n, o);
	}
	function _0(e, t) {
		const n = [];
		for (; e.length > 0 || t.length > 0;) {
			const r = e[0], s = t[0];
			let i;
			r && (!s || r.seq1Range.start < s.seq1Range.start) ? i = e.shift() : i = t.shift(), n.length > 0 && n[n.length - 1].seq1Range.endExclusive >= i.seq1Range.start ? n[n.length - 1] = n[n.length - 1].join(i) : n.push(i);
		}
		return n;
	}
	function N0(e, t, n) {
		let r = n;
		if (r.length === 0) return r;
		let s = 0, i;
		do {
			i = !1;
			const l = [r[0]];
			for (let u = 1; u < r.length; u++) {
				let m = function(g, f) {
					const d = new H(h.seq1Range.endExclusive, c.seq1Range.start);
					return e.getText(d).replace(/\s/g, "").length <= 4 && (g.seq1Range.length + g.seq2Range.length > 5 || f.seq1Range.length + f.seq2Range.length > 5);
				};
				const c = r[u], h = l[l.length - 1];
				m(h, c) ? (i = !0, l[l.length - 1] = l[l.length - 1].join(c)) : l.push(c);
			}
			r = l;
		} while (s++ < 10 && i);
		return r;
	}
	function R0(e, t, n) {
		let r = n;
		if (r.length === 0) return r;
		let s = 0, i;
		do {
			i = !1;
			const u = [r[0]];
			for (let c = 1; c < r.length; c++) {
				let g = function(f, d) {
					const p = new H(m.seq1Range.endExclusive, h.seq1Range.start);
					if (e.countLinesIn(p) > 5 || p.length > 500) return !1;
					const y = e.getText(p).trim();
					if (y.length > 20 || y.split(/\r\n|\r|\n/).length > 1) return !1;
					const v = e.countLinesIn(f.seq1Range), L = f.seq1Range.length, b = t.countLinesIn(f.seq2Range), x = f.seq2Range.length, N = e.countLinesIn(d.seq1Range), R = d.seq1Range.length, _ = t.countLinesIn(d.seq2Range), S = d.seq2Range.length, M = 130;
					function $(A) {
						return Math.min(A, M);
					}
					return Math.pow(Math.pow($(v * 40 + L), 1.5) + Math.pow($(b * 40 + x), 1.5), 1.5) + Math.pow(Math.pow($(N * 40 + R), 1.5) + Math.pow($(_ * 40 + S), 1.5), 1.5) > (M ** 1.5) ** 1.5 * 1.3;
				};
				const h = r[c], m = u[u.length - 1];
				g(m, h) ? (i = !0, u[u.length - 1] = u[u.length - 1].join(h)) : u.push(h);
			}
			r = u;
		} while (s++ < 10 && i);
		const o = [];
		return S0(r, (u, c, h) => {
			let m = c;
			function g(L) {
				return L.length > 0 && L.trim().length <= 3 && c.seq1Range.length + c.seq2Range.length > 100;
			}
			const f = e.extendToFullLines(c.seq1Range), d = e.getText(new H(f.start, c.seq1Range.start));
			g(d) && (m = m.deltaStart(-d.length));
			const p = e.getText(new H(c.seq1Range.endExclusive, f.endExclusive));
			g(p) && (m = m.deltaEnd(p.length));
			const y = me.fromOffsetPairs(u ? u.getEndExclusives() : Ne.zero, h ? h.getStarts() : Ne.max), v = m.intersect(y);
			o.length > 0 && v.getStarts().equals(o[o.length - 1].getEndExclusives()) ? o[o.length - 1] = o[o.length - 1].join(v) : o.push(v);
		}), o;
	}
	function S0(e, t) {
		for (let n = 0; n < e.length; n++) t(e[n - 1], e[n], e[n + 1]);
	}
	const P1 = {
		Space: 32,
		Tab: 9
	};
	var D1 = class {
		constructor(e, t) {
			C(this, "trimmedHash", void 0), C(this, "lines", void 0), this.trimmedHash = e, this.lines = t;
		}
		getElement(e) {
			return this.trimmedHash[e];
		}
		get length() {
			return this.trimmedHash.length;
		}
		getBoundaryScore(e) {
			return 1e3 - ((e === 0 ? 0 : I1(this.lines[e - 1])) + (e === this.lines.length ? 0 : I1(this.lines[e])));
		}
		getText(e) {
			return this.lines.slice(e.start, e.endExclusive).join(`
`);
		}
		isStronglyEqual(e, t) {
			return this.lines[e] === this.lines[t];
		}
	};
	function I1(e) {
		let t = 0;
		for (; t < e.length && (e.charCodeAt(t) === P1.Space || e.charCodeAt(t) === P1.Tab);) t++;
		return t;
	}
	function pn(e, t) {
		let n = 0, r = e.length - 1;
		for (; n <= r;) {
			const s = Math.floor((n + r) / 2);
			t(e[s]) ? n = s + 1 : r = s - 1;
		}
		return r;
	}
	function Ie(e, t) {
		const n = pn(e, t);
		return n >= 0 ? e[n] : void 0;
	}
	function Rr(e, t) {
		let n = 0, r = e.length - 1;
		for (; n <= r;) {
			const s = Math.floor((n + r) / 2);
			t(e[s]) ? r = s - 1 : n = s + 1;
		}
		return n;
	}
	function x0(e, t) {
		const n = Rr(e, t);
		return n < e.length ? e[n] : void 0;
	}
	const J = {
		LineFeed: 10,
		CarriageReturn: 13,
		Space: 32,
		Tab: 9,
		a: 97,
		z: 122,
		A: 65,
		Z: 90,
		Digit0: 48,
		Digit9: 57,
		Comma: 44,
		Semicolon: 59
	};
	function E0(e) {
		return e === J.Space || e === J.Tab;
	}
	var Me = class Na {
		constructor(t, n, r, s) {
			C(this, "startLineNumber", void 0), C(this, "startColumn", void 0), C(this, "endLineNumber", void 0), C(this, "endColumn", void 0), this.startLineNumber = t, this.startColumn = n, this.endLineNumber = r, this.endColumn = s;
		}
		static fromPositions(t, n) {
			return new Na(t.lineNumber, t.column, n.lineNumber, n.column);
		}
	}, je = class {
		constructor(e, t) {
			C(this, "lineNumber", void 0), C(this, "column", void 0), this.lineNumber = e, this.column = t;
		}
		isBefore(e) {
			return this.lineNumber < e.lineNumber ? !0 : e.lineNumber < this.lineNumber ? !1 : this.column < e.column;
		}
	}, F1 = class {
		constructor(e, t) {
			C(this, "lines", void 0), C(this, "elements", []), C(this, "firstElementOffsetByLineIdx", []), C(this, "lineStartOffsets", []), C(this, "_range", void 0), this.lines = e, this._range = t, this.firstElementOffsetByLineIdx.push(0);
			for (let n = this._range.startLineNumber; n <= this._range.endLineNumber; n++) {
				let r = e[n - 1], s = 0;
				n === this._range.startLineNumber && this._range.startColumn > 1 && (s = this._range.startColumn - 1, r = r.substring(s)), this.lineStartOffsets.push(s);
				const i = n === this._range.endLineNumber ? Math.min(this._range.endColumn - 1 - s, r.length) : r.length;
				for (let o = 0; o < i; o++) this.elements.push(r.charCodeAt(o));
				n < this._range.endLineNumber && (this.elements.push(10), this.firstElementOffsetByLineIdx.push(this.elements.length));
			}
		}
		toString() {
			return `Slice: "${this.text}"`;
		}
		get text() {
			return this.getText(new H(0, this.length));
		}
		getText(e) {
			return this.elements.slice(e.start, e.endExclusive).map((t) => String.fromCharCode(t)).join("");
		}
		getElement(e) {
			return this.elements[e];
		}
		get length() {
			return this.elements.length;
		}
		getBoundaryScore(e) {
			const t = V1(e > 0 ? this.elements[e - 1] : -1), n = V1(e < this.elements.length ? this.elements[e] : -1);
			if (t === 7 && n === 8) return 0;
			if (t === 8) return 150;
			let r = 0;
			return t !== n && (r += 10, t === 0 && n === 1 && (r += 1)), r += B1(t), r += B1(n), r;
		}
		translateOffset(e) {
			const t = pn(this.firstElementOffsetByLineIdx, (r) => r <= e), n = e - this.firstElementOffsetByLineIdx[t];
			return new je(this._range.startLineNumber + t, 1 + this.lineStartOffsets[t] + n);
		}
		translateRange(e) {
			return Me.fromPositions(this.translateOffset(e.start), this.translateOffset(e.endExclusive));
		}
		findWordContaining(e) {
			if (e < 0 || e >= this.elements.length || !pt(this.elements[e])) return;
			let t = e;
			for (; t > 0 && pt(this.elements[t - 1]);) t--;
			let n = e;
			for (; n < this.elements.length && pt(this.elements[n]);) n++;
			return new H(t, n);
		}
		findSubWordContaining(e) {
			if (e < 0 || e >= this.elements.length || !pt(this.elements[e])) return;
			let t = e;
			for (; t > 0 && pt(this.elements[t - 1]) && !q1(this.elements[t]);) t--;
			let n = e;
			for (; n < this.elements.length && pt(this.elements[n]) && !q1(this.elements[n]);) n++;
			return new H(t, n);
		}
		countLinesIn(e) {
			return this.translateOffset(e.endExclusive).lineNumber - this.translateOffset(e.start).lineNumber;
		}
		isStronglyEqual(e, t) {
			return this.elements[e] === this.elements[t];
		}
		extendToFullLines(e) {
			return new H(Ie(this.firstElementOffsetByLineIdx, (r) => r <= e.start) ?? 0, x0(this.firstElementOffsetByLineIdx, (r) => e.endExclusive <= r) ?? this.elements.length);
		}
	};
	function pt(e) {
		return e >= J.a && e <= J.z || e >= J.A && e <= J.Z || e >= J.Digit0 && e <= J.Digit9;
	}
	function q1(e) {
		return e >= J.A && e <= J.Z;
	}
	const C0 = {
		0: 0,
		1: 0,
		2: 0,
		3: 10,
		4: 2,
		5: 30,
		6: 3,
		7: 10,
		8: 10
	};
	function B1(e) {
		return C0[e];
	}
	function V1(e) {
		return e === J.LineFeed ? 8 : e === J.CarriageReturn ? 7 : E0(e) ? 6 : e >= J.a && e <= J.z ? 0 : e >= J.A && e <= J.Z ? 1 : e >= J.Digit0 && e <= J.Digit9 ? 2 : e === -1 ? 3 : e === J.Comma || e === J.Semicolon ? 5 : 4;
	}
	var Z = class xn {
		constructor(t, n) {
			if (C(this, "startLineNumber", void 0), C(this, "endLineNumberExclusive", void 0), this.startLineNumber = t, this.endLineNumberExclusive = n, t > n) throw new Error(`Invalid range: ${t} > ${n}`);
		}
		get isEmpty() {
			return this.startLineNumber === this.endLineNumberExclusive;
		}
		get length() {
			return this.endLineNumberExclusive - this.startLineNumber;
		}
		join(t) {
			return new xn(Math.min(this.startLineNumber, t.startLineNumber), Math.max(this.endLineNumberExclusive, t.endLineNumberExclusive));
		}
		contains(t) {
			return this.startLineNumber <= t && t < this.endLineNumberExclusive;
		}
		delta(t) {
			return new xn(this.startLineNumber + t, this.endLineNumberExclusive + t);
		}
		intersect(t) {
			const n = Math.max(this.startLineNumber, t.startLineNumber), r = Math.min(this.endLineNumberExclusive, t.endLineNumberExclusive);
			if (n <= r) return new xn(n, r);
		}
		intersectsOrTouches(t) {
			return this.startLineNumber <= t.endLineNumberExclusive && t.startLineNumber <= this.endLineNumberExclusive;
		}
		toOffsetRange() {
			return new H(this.startLineNumber - 1, this.endLineNumberExclusive - 1);
		}
		toString() {
			return `[${this.startLineNumber}, ${this.endLineNumberExclusive})`;
		}
	}, Bt = class {
		constructor(e, t) {
			C(this, "originalRange", void 0), C(this, "modifiedRange", void 0), this.originalRange = e, this.modifiedRange = t;
		}
		toString() {
			return `${$1(this.originalRange)} <-> ${$1(this.modifiedRange)}`;
		}
		static assertSorted(e) {
			for (let t = 1; t < e.length; t++) {
				const n = e[t - 1], r = e[t];
				if (!(n.originalRange.endLineNumber <= r.originalRange.startLineNumber || n.originalRange.endLineNumber === r.originalRange.startLineNumber && n.originalRange.endColumn <= r.originalRange.startColumn)) throw new Error("RangeMappings must be sorted");
			}
		}
	};
	function $1(e) {
		return `(${e.startLineNumber}:${e.startColumn})-(${e.endLineNumber}:${e.endColumn})`;
	}
	var wt = class Ra {
		constructor(t, n) {
			C(this, "original", void 0), C(this, "modified", void 0), this.original = t, this.modified = n;
		}
		toString() {
			return `${this.original} <-> ${this.modified}`;
		}
		join(t) {
			return new Ra(this.original.join(t.original), this.modified.join(t.modified));
		}
		toRangeMapping2(t, n) {
			const r = (i, o) => i >= 1 && i <= o.length, s = (i, o, l) => {
				if (i < 1) return new je(1, 1);
				if (i > l.length) return new je(l.length, l[l.length - 1].length + 1);
				const u = l[i - 1];
				return o > u.length + 1 ? new je(i, u.length + 1) : new je(i, o);
			};
			if (r(this.original.endLineNumberExclusive, t) && r(this.modified.endLineNumberExclusive, n)) return new Bt(new Me(this.original.startLineNumber, 1, this.original.endLineNumberExclusive, 1), new Me(this.modified.startLineNumber, 1, this.modified.endLineNumberExclusive, 1));
			if (!this.original.isEmpty && !this.modified.isEmpty) return new Bt(Me.fromPositions(new je(this.original.startLineNumber, 1), s(this.original.endLineNumberExclusive - 1, Number.MAX_SAFE_INTEGER, t)), Me.fromPositions(new je(this.modified.startLineNumber, 1), s(this.modified.endLineNumberExclusive - 1, Number.MAX_SAFE_INTEGER, n)));
			if (this.original.startLineNumber > 1 && this.modified.startLineNumber > 1) return new Bt(Me.fromPositions(s(this.original.startLineNumber - 1, Number.MAX_SAFE_INTEGER, t), s(this.original.endLineNumberExclusive - 1, Number.MAX_SAFE_INTEGER, t)), Me.fromPositions(s(this.modified.startLineNumber - 1, Number.MAX_SAFE_INTEGER, n), s(this.modified.endLineNumberExclusive - 1, Number.MAX_SAFE_INTEGER, n)));
			throw new Error("Invalid diff: cannot convert to range mapping");
		}
	}, Sr = class extends wt {
		constructor(e, t, n) {
			super(e, t), C(this, "innerChanges", void 0), this.innerChanges = n;
		}
	}, xr = class {
		constructor(e, t, n) {
			C(this, "changes", void 0), C(this, "moves", void 0), C(this, "hitTimeout", void 0), this.changes = e, this.moves = t, this.hitTimeout = n;
		}
	}, A0 = class {
		constructor(e, t) {
			C(this, "lineRangeMapping", void 0), C(this, "changes", void 0), this.lineRangeMapping = e, this.changes = t;
		}
	};
	function W1(e, t, n, r = !1) {
		const s = [];
		for (const i of k0(e.map((o) => M0(o, t, n)), (o, l) => o.original.intersectsOrTouches(l.original) || o.modified.intersectsOrTouches(l.modified))) {
			const o = i[0], l = i[i.length - 1];
			s.push(new Sr(o.original.join(l.original), o.modified.join(l.modified), i.map((u) => u.innerChanges[0])));
		}
		if (!r) for (let i = 1; i < s.length; i++) {
			const o = s[i - 1], l = s[i];
			if (o.original.endLineNumberExclusive > l.original.startLineNumber || o.modified.endLineNumberExclusive > l.modified.startLineNumber) break;
		}
		return s;
	}
	function M0(e, t, n) {
		let r = 0, s = 0;
		e.modifiedRange.endColumn === 1 && e.originalRange.endColumn === 1 && e.originalRange.startLineNumber + r <= e.originalRange.endLineNumber && e.modifiedRange.startLineNumber + r <= e.modifiedRange.endLineNumber && (s = -1), e.modifiedRange.startColumn - 1 >= (n[e.modifiedRange.startLineNumber - 1]?.length ?? 0) && e.originalRange.startColumn - 1 >= (t[e.originalRange.startLineNumber - 1]?.length ?? 0) && e.originalRange.startLineNumber <= e.originalRange.endLineNumber + s && e.modifiedRange.startLineNumber <= e.modifiedRange.endLineNumber + s && (r = 1);
		return new Sr(new Z(e.originalRange.startLineNumber + r, e.originalRange.endLineNumber + 1 + s), new Z(e.modifiedRange.startLineNumber + r, e.modifiedRange.endLineNumber + 1 + s), [e]);
	}
	function* k0(e, t) {
		let n, r;
		for (const s of e) r !== void 0 && t(r, s) ? n.push(s) : (n && (yield n), n = [s]), r = s;
		n && (yield n);
	}
	var U1 = class {
		constructor(e) {
			C(this, "lines", void 0), this.lines = e;
		}
		get lineCount() {
			return this.lines.length;
		}
		getLineContent(e) {
			return this.lines[e - 1];
		}
	}, H1 = class Xt {
		constructor(t = []) {
			C(this, "_normalizedRanges", void 0), this._normalizedRanges = t;
		}
		get ranges() {
			return this._normalizedRanges;
		}
		addRange(t) {
			if (t.length === 0) return;
			const n = Rr(this._normalizedRanges, (s) => s.endLineNumberExclusive >= t.startLineNumber), r = pn(this._normalizedRanges, (s) => s.startLineNumber <= t.endLineNumberExclusive) + 1;
			if (n === r) this._normalizedRanges.splice(n, 0, t);
			else if (n === r - 1) this._normalizedRanges[n] = this._normalizedRanges[n].join(t);
			else {
				const s = this._normalizedRanges[n].join(this._normalizedRanges[r - 1]).join(t);
				this._normalizedRanges.splice(n, r - n, s);
			}
		}
		contains(t) {
			const n = Ie(this._normalizedRanges, (r) => r.startLineNumber <= t);
			return !!n && n.endLineNumberExclusive > t;
		}
		subtractFrom(t) {
			const n = Rr(this._normalizedRanges, (o) => o.endLineNumberExclusive >= t.startLineNumber), r = pn(this._normalizedRanges, (o) => o.startLineNumber <= t.endLineNumberExclusive) + 1;
			if (n === r) return new Xt([t]);
			const s = [];
			let i = t.startLineNumber;
			for (let o = n; o < r; o++) {
				const l = this._normalizedRanges[o];
				l.startLineNumber > i && s.push(new Z(i, l.startLineNumber)), i = l.endLineNumberExclusive;
			}
			return i < t.endLineNumberExclusive && s.push(new Z(i, t.endLineNumberExclusive)), new Xt(s);
		}
		getIntersection(t) {
			const n = [];
			let r = 0, s = 0;
			for (; r < this._normalizedRanges.length && s < t._normalizedRanges.length;) {
				const i = this._normalizedRanges[r], o = t._normalizedRanges[s], l = i.intersect(o);
				l && !l.isEmpty && n.push(l), i.endLineNumberExclusive < o.endLineNumberExclusive ? r++ : s++;
			}
			return new Xt(n);
		}
		getWithDelta(t) {
			return new Xt(this._normalizedRanges.map((n) => n.delta(t)));
		}
		toString() {
			return this._normalizedRanges.map((t) => t.toString()).join(", ");
		}
	};
	function T0(e, t, n, r, s, i) {
		let { moves: o, excludedChanges: l } = P0(e, t, n, i);
		if (!i.isValid()) return [];
		const u = D0(e.filter((c) => !l.has(c)), r, s, t, n, i);
		return o.push(...u), o = I0(o), o = o.filter((c) => {
			const h = t.slice(c.original.startLineNumber - 1, c.original.endLineNumberExclusive - 1).map((m) => m.trim());
			return h.join(`
`).length >= 15 && h.filter((m) => m.length >= 2).length >= 2;
		}), o = F0(e, o), o;
	}
	function P0(e, t, n, r) {
		const s = [], i = e.filter((u) => u.modified.isEmpty && u.original.length >= 3).map((u) => new Er(u.original, t, u)), o = new Set(e.filter((u) => u.original.isEmpty && u.modified.length >= 3).map((u) => new Er(u.modified, n, u))), l = /* @__PURE__ */ new Set();
		for (const u of i) {
			let c = -1, h;
			for (const m of o) {
				const g = u.computeSimilarity(m);
				g > c && (c = g, h = m);
			}
			if (c > .9 && h && (o.delete(h), s.push(new wt(u.range, h.range)), l.add(u.source), l.add(h.source)), !r.isValid()) return {
				moves: s,
				excludedChanges: l
			};
		}
		return {
			moves: s,
			excludedChanges: l
		};
	}
	function D0(e, t, n, r, s, i) {
		const o = [], l = /* @__PURE__ */ new Map();
		for (const m of e) for (let g = m.original.startLineNumber; g < m.original.endLineNumberExclusive - 2; g++) {
			const f = `${t[g - 1]}:${t[g + 1 - 1]}:${t[g + 2 - 1]}`;
			let d = l.get(f);
			d || (d = [], l.set(f, d)), d.push(new Z(g, g + 3));
		}
		const u = [];
		e.sort((m, g) => m.modified.startLineNumber - g.modified.startLineNumber);
		for (const m of e) {
			let g = [];
			for (let f = m.modified.startLineNumber; f < m.modified.endLineNumberExclusive - 2; f++) {
				const d = `${n[f - 1]}:${n[f + 1 - 1]}:${n[f + 2 - 1]}`, p = new Z(f, f + 3), y = [];
				for (const v of l.get(d) ?? []) {
					const L = g.find((x) => x.originalLineRange.endLineNumberExclusive + 1 === v.endLineNumberExclusive && x.modifiedLineRange.endLineNumberExclusive + 1 === p.endLineNumberExclusive);
					if (L) {
						L.originalLineRange = new Z(L.originalLineRange.startLineNumber, v.endLineNumberExclusive), L.modifiedLineRange = new Z(L.modifiedLineRange.startLineNumber, p.endLineNumberExclusive), y.push(L);
						continue;
					}
					const b = {
						modifiedLineRange: p,
						originalLineRange: v
					};
					u.push(b), y.push(b);
				}
				g = y;
			}
			if (!i.isValid()) return [];
		}
		u.sort((m, g) => g.modifiedLineRange.length - m.modifiedLineRange.length);
		const c = new H1(), h = new H1();
		for (const m of u) {
			const g = m.modifiedLineRange.startLineNumber - m.originalLineRange.startLineNumber, f = c.subtractFrom(m.modifiedLineRange), d = h.subtractFrom(m.originalLineRange).getWithDelta(g), p = f.getIntersection(d);
			for (const y of p.ranges) {
				if (y.length < 3) continue;
				const v = y, L = y.delta(-g);
				o.push(new wt(L, v)), c.addRange(v), h.addRange(L);
			}
		}
		o.sort((m, g) => m.original.startLineNumber - g.original.startLineNumber);
		for (let m = 0; m < o.length; m++) {
			const g = o[m], f = Ie(e, (N) => N.original.startLineNumber <= g.original.startLineNumber), d = Ie(e, (N) => N.modified.startLineNumber <= g.modified.startLineNumber), p = Math.max(g.original.startLineNumber - f.original.startLineNumber, g.modified.startLineNumber - d.modified.startLineNumber), y = Ie(e, (N) => N.original.startLineNumber < g.original.endLineNumberExclusive), v = Ie(e, (N) => N.modified.startLineNumber < g.modified.endLineNumberExclusive), L = Math.max(y.original.endLineNumberExclusive - g.original.endLineNumberExclusive, v.modified.endLineNumberExclusive - g.modified.endLineNumberExclusive);
			let b;
			for (b = 0; b < p; b++) {
				const N = g.original.startLineNumber - b - 1, R = g.modified.startLineNumber - b - 1;
				if (N < 1 || R < 1 || c.contains(R) || h.contains(N) || !z1(r[N - 1], s[R - 1], i)) break;
			}
			b > 0 && (h.addRange(new Z(g.original.startLineNumber - b, g.original.startLineNumber)), c.addRange(new Z(g.modified.startLineNumber - b, g.modified.startLineNumber)));
			let x;
			for (x = 0; x < L; x++) {
				const N = g.original.endLineNumberExclusive + x, R = g.modified.endLineNumberExclusive + x;
				if (N > r.length || R > s.length || c.contains(R) || h.contains(N) || !z1(r[N - 1], s[R - 1], i)) break;
			}
			x > 0 && (h.addRange(new Z(g.original.endLineNumberExclusive, g.original.endLineNumberExclusive + x)), c.addRange(new Z(g.modified.endLineNumberExclusive, g.modified.endLineNumberExclusive + x))), (b > 0 || x > 0) && (o[m] = new wt(new Z(g.original.startLineNumber - b, g.original.endLineNumberExclusive + x), new Z(g.modified.startLineNumber - b, g.modified.endLineNumberExclusive + x)));
		}
		return o;
	}
	function z1(e, t, n) {
		if (e.trim() === t.trim()) return !0;
		if (e.length > 300 && t.length > 300) return !1;
		const r = new E1().compute(new O1(e), new O1(t), n);
		let s = 0;
		const i = me.invert(r.diffs, e.length);
		for (const u of i) for (let c = u.seq1Range.start; c < u.seq1Range.endExclusive; c++) j1(e.charCodeAt(c)) || s++;
		function o(u) {
			let c = 0;
			for (let h = 0; h < e.length; h++) j1(u.charCodeAt(h)) || c++;
			return c;
		}
		const l = o(e.length > t.length ? e : t);
		return s / l > .6 && l > 10;
	}
	var O1 = class {
		constructor(e) {
			C(this, "_text", void 0);
			const t = e.trimStart(), n = e.length - t.length, r = t.trimEnd();
			this._text = r.substring(0, Math.max(0, Math.min(e.length - 1 - n, r.length)));
		}
		get length() {
			return this._text.length;
		}
		getElement(e) {
			return this._text.charCodeAt(e);
		}
		isStronglyEqual(e, t) {
			return this.getElement(e) === this.getElement(t);
		}
	};
	function I0(e) {
		if (e.length === 0) return e;
		e.sort((n, r) => n.original.startLineNumber - r.original.startLineNumber);
		const t = [e[0]];
		for (let n = 1; n < e.length; n++) {
			const r = t[t.length - 1], s = e[n], i = s.original.startLineNumber - r.original.endLineNumberExclusive, o = s.modified.startLineNumber - r.modified.endLineNumberExclusive;
			if (i >= 0 && o >= 0 && i + o <= 2) {
				t[t.length - 1] = r.join(s);
				continue;
			}
			t.push(s);
		}
		return t;
	}
	function F0(e, t) {
		return t.filter((n) => (Ie(e, (r) => r.original.startLineNumber < n.original.endLineNumberExclusive) || new wt(new Z(1, 1), new Z(1, 1))) !== Ie(e, (r) => r.modified.startLineNumber < n.modified.endLineNumberExclusive));
	}
	function j1(e) {
		return e === 32 || e === 9;
	}
	var Er = class Or {
		static _getKey(t) {
			let n = this._chrKeys.get(t);
			return n === void 0 && (n = this._chrKeys.size, this._chrKeys.set(t, n)), n;
		}
		constructor(t, n, r) {
			C(this, "range", void 0), C(this, "source", void 0), C(this, "_totalCount", void 0), C(this, "_histogram", []), this.range = t, this.source = r;
			let s = 0;
			for (let i = t.startLineNumber - 1; i < t.endLineNumberExclusive - 1; i++) {
				const o = n[i];
				for (let u = 0; u < o.length; u++) {
					s++;
					const c = Or._getKey(o[u]);
					this._histogram[c] = (this._histogram[c] || 0) + 1;
				}
				s++;
				const l = Or._getKey(`
`);
				this._histogram[l] = (this._histogram[l] || 0) + 1;
			}
			this._totalCount = s;
		}
		computeSimilarity(t) {
			let n = 0;
			const r = Math.max(this._histogram.length, t._histogram.length);
			for (let s = 0; s < r; s++) n += Math.abs((this._histogram[s] ?? 0) - (t._histogram[s] ?? 0));
			return 1 - n / (this._totalCount + t._totalCount);
		}
	};
	C(Er, "_chrKeys", /* @__PURE__ */ new Map());
	var q0 = class {
		constructor() {
			C(this, "_dynamicProgrammingDiffing", new w0()), C(this, "_myersDiffingAlgorithm", new E1());
		}
		computeDiff(e, t, n) {
			if (e.length <= 1 && V0(e, t)) return new xr([], [], !1);
			if (e.length === 1 && e[0].length === 0 || t.length === 1 && t[0].length === 0) return new xr([new Sr(new Z(1, e.length + 1), new Z(1, t.length + 1), [new Bt(new Me(1, 1, e.length, e[e.length - 1].length + 1), new Me(1, 1, t.length, t[t.length - 1].length + 1))])], [], !1);
			const r = n.maxComputationTimeMs === 0 ? qt.instance : new d0(n.maxComputationTimeMs), s = /* @__PURE__ */ new Map();
			function i(N) {
				let R = s.get(N);
				return R === void 0 && (R = s.size, s.set(N, R)), R;
			}
			const o = e.map((N) => i(N.trim())), l = t.map((N) => i(N.trim())), u = new D1(o, e), c = new D1(l, t), h = u.length + c.length < 1700 ? this._dynamicProgrammingDiffing.compute(u, c, r, (N, R) => e[N] === t[R] ? t[R].length === 0 ? .1 : 1 + Math.log(1 + t[R].length) : .99) : this._myersDiffingAlgorithm.compute(u, c, r);
			let m = h.diffs, g = h.hitTimeout;
			m = A1(u, c, m), m = N0(u, c, m);
			const f = [], d = (N) => {
				for (let R = 0; R < N; R++) {
					const _ = p + R, S = y + R;
					if (e[_] !== t[S]) {
						const M = this._refineDiff(e, t, new me(new H(_, _ + 1), new H(S, S + 1)), r, n);
						for (const $ of M.mappings) f.push($);
						M.hitTimeout && (g = !0);
					}
				}
			};
			let p = 0, y = 0;
			for (const N of m) {
				d(N.seq1Range.start - p), p = N.seq1Range.endExclusive, y = N.seq2Range.endExclusive;
				const R = this._refineDiff(e, t, N, r, n);
				R.hitTimeout && (g = !0);
				for (const _ of R.mappings) f.push(_);
			}
			d(e.length - p);
			const v = new U1(e), L = new U1(t), b = W1(f, v.lines, L.lines);
			return new xr(b, n.computeMoves ? this._computeMoves(b, e, t, o, l, r, n) : [], g);
		}
		_computeMoves(e, t, n, r, s, i, o) {
			return T0(e, t, n, r, s, i).map((l) => {
				return new A0(l, W1(this._refineDiff(t, n, new me(l.original.toOffsetRange(), l.modified.toOffsetRange()), i, o).mappings, t, n, !0));
			});
		}
		_refineDiff(e, t, n, r, s) {
			const i = B0(n).toRangeMapping2(e, t), o = new F1(e, i.originalRange), l = new F1(t, i.modifiedRange), u = o.length + l.length < 500 ? this._dynamicProgrammingDiffing.compute(o, l, r) : this._myersDiffingAlgorithm.compute(o, l, r);
			let c = u.diffs;
			return c = A1(o, l, c), c = T1(o, l, c, (h, m) => h.findWordContaining(m)), s.extendToSubwords && (c = T1(o, l, c, (h, m) => h.findSubWordContaining(m), !0)), c = L0(o, l, c), c = R0(o, l, c), {
				mappings: c.map((h) => new Bt(o.translateRange(h.seq1Range), l.translateRange(h.seq2Range))),
				hitTimeout: u.hitTimeout
			};
		}
	};
	function B0(e) {
		return new wt(new Z(e.seq1Range.start + 1, e.seq1Range.endExclusive + 1), new Z(e.seq2Range.start + 1, e.seq2Range.endExclusive + 1));
	}
	function V0(e, t) {
		if (e.length !== t.length) return !1;
		for (let n = 0; n < e.length; n++) if (e[n] !== t[n]) return !1;
		return !0;
	}
	var G1, Cr, $0 = class {
		constructor(e, t) {
			C(this, "original", void 0), C(this, "modified", void 0), this.original = e, this.modified = t;
		}
		toString() {
			return `${this.original} <-> ${this.modified}`;
		}
	}, Re = class {
		constructor(e, t) {
			C(this, "range", void 0), C(this, "newText", void 0), this.range = e, this.newText = t;
		}
		get isEmpty() {
			return this.range.isEmpty && this.newText.length === 0;
		}
		toString() {
			return `${this.range}->${JSON.stringify(this.newText)}`;
		}
	}, Ge = class Qt {
		static single(t) {
			return new Qt([t]);
		}
		static of(t) {
			for (let n = 1; n < t.length; n++) {
				const r = t[n - 1], s = t[n];
				if (r.range.endExclusive > s.range.start) throw new Error(`StringEdit.of: replacements must be sorted and non-overlapping (${r.range} vs ${s.range})`);
			}
			return new Qt(t);
		}
		constructor(t) {
			C(this, "replacements", void 0), this.replacements = t;
		}
		get isEmpty() {
			return this.replacements.length === 0;
		}
		apply(t) {
			if (this.replacements.length === 0) return t;
			const n = [];
			let r = 0;
			for (const s of this.replacements) n.push(t.substring(r, s.range.start)), n.push(s.newText), r = s.range.endExclusive;
			return n.push(t.substring(r)), n.join("");
		}
		inverse(t) {
			const n = [];
			let r = 0;
			for (const s of this.replacements) {
				const i = s.range.start + r, o = i + s.newText.length, l = t.substring(s.range.start, s.range.endExclusive);
				n.push(new Re(new H(i, o), l)), r += s.newText.length - s.range.length;
			}
			return new Qt(n);
		}
		normalize() {
			const t = [];
			for (const n of this.replacements) {
				if (n.isEmpty) continue;
				const r = t[t.length - 1];
				r && r.range.endExclusive === n.range.start ? t[t.length - 1] = new Re(new H(r.range.start, n.range.endExclusive), r.newText + n.newText) : t.push(n);
			}
			return new Qt(t);
		}
		toString() {
			return `StringEdit[${this.replacements.map((t) => t.toString()).join(", ")}]`;
		}
	};
	G1 = Ge, C(Ge, "empty", new G1([]));
	var Vt = class {
		constructor(e, t, n) {
			C(this, "range", void 0), C(this, "newText", void 0), C(this, "data", void 0), this.range = e, this.newText = t, this.data = n;
		}
		get isEmpty() {
			return this.range.isEmpty && this.newText.length === 0;
		}
		toString() {
			return `${this.range}->${JSON.stringify(this.newText)}#${this.data}`;
		}
	}, W0 = class Je {
		static empty() {
			return new Je([]);
		}
		static single(t) {
			return new Je([t]);
		}
		static of(t) {
			for (let n = 1; n < t.length; n++) {
				const r = t[n - 1], s = t[n];
				if (r.range.endExclusive > s.range.start) throw new Error(`AnnotatedStringEdit.of: replacements must be sorted and non-overlapping (${r.range} vs ${s.range})`);
			}
			return new Je(t);
		}
		constructor(t) {
			C(this, "replacements", void 0), this.replacements = t;
		}
		get isEmpty() {
			return this.replacements.length === 0;
		}
		apply(t) {
			if (this.replacements.length === 0) return t;
			const n = [];
			let r = 0;
			for (const s of this.replacements) n.push(t.substring(r, s.range.start)), n.push(s.newText), r = s.range.endExclusive;
			return n.push(t.substring(r)), n.join("");
		}
		inverse(t, n) {
			const r = [];
			let s = 0;
			for (const i of this.replacements) {
				const o = i.range.start + s, l = o + i.newText.length, u = t.substring(i.range.start, i.range.endExclusive);
				r.push(new Vt(new H(o, l), u, n(i.data))), s += i.newText.length - i.range.length;
			}
			return new Je(r);
		}
		normalize() {
			const t = [];
			for (const n of this.replacements) {
				if (n.isEmpty) continue;
				const r = t[t.length - 1];
				if (r && r.range.endExclusive === n.range.start) {
					const s = r.data.join(n.data);
					if (s !== void 0) {
						t[t.length - 1] = new Vt(new H(r.range.start, n.range.endExclusive), r.newText + n.newText, s);
						continue;
					}
				}
				t.push(n);
			}
			return new Je(t);
		}
		mapData(t) {
			return new Je(this.replacements.map((n) => new Vt(n.range, n.newText, t(n.data))));
		}
		stripData() {
			return Ge.of(this.replacements.map((t) => new Re(t.range, t.newText)));
		}
		toString() {
			return `AnnotatedStringEdit[${this.replacements.map((t) => t.toString()).join(", ")}]`;
		}
	}, $t = class {
		constructor(e) {
			C(this, "isTrimWhitespaceChange", void 0), this.isTrimWhitespaceChange = e;
		}
		join(e) {
			if (this.isTrimWhitespaceChange === e.isTrimWhitespaceChange) return this;
		}
		toString() {
			return this.isTrimWhitespaceChange ? "trimWhitespace" : "change";
		}
	};
	Cr = $t, C($t, "change", new Cr(!1)), C($t, "trimWhitespace", new Cr(!0));
	var U0 = class {
		constructor(e, t) {
			C(this, "range", void 0), C(this, "innerEdit", void 0), this.range = e, this.innerEdit = t;
		}
		toString() {
			return `Move ${this.range}` + (this.innerEdit.isEmpty ? "" : ` (${this.innerEdit})`);
		}
	}, H0 = class {
		constructor(e, t, n) {
			C(this, "edits", void 0), C(this, "moves", void 0), C(this, "hitTimeout", void 0), this.edits = e, this.moves = t, this.hitTimeout = n;
		}
	};
	function z0(e, t, n, r, s) {
		const i = Y1(r), o = Y1(s), l = [];
		for (const h of e.changes) O0(h, t, n, r, s, i, o, l);
		return new H0(W0.of(l), e.moves.map((h) => j0(h, t, n, r, s, i, o)), e.hitTimeout);
	}
	function O0(e, t, n, r, s, i, o, l) {
		if (e.innerChanges && e.innerChanges.length > 0) {
			for (const m of e.innerChanges) {
				const g = wn(m.originalRange, t, r, i), f = wn(m.modifiedRange, n, s, o), d = n.substring(f.start, f.endExclusive);
				l.push(new Vt(g, d, X1(t, g, n, f)));
			}
			return;
		}
		const u = bt(e.original.startLineNumber, e.original.endLineNumberExclusive, t, i), c = bt(e.modified.startLineNumber, e.modified.endLineNumberExclusive, n, o), h = n.substring(c.start, c.endExclusive);
		l.push(new Vt(u, h, X1(t, u, n, c)));
	}
	function X1(e, t, n, r) {
		return Q1(e, t) && Q1(n, r) ? $t.trimWhitespace : $t.change;
	}
	const Ar = /^[^\S\n]*$/;
	function Q1(e, t) {
		if (!Ar.test(e.substring(t.start, t.endExclusive))) return !1;
		const n = e.lastIndexOf(`
`, t.start - 1) + 1, r = e.indexOf(`
`, t.endExclusive), s = r === -1 ? e.length : r;
		return Ar.test(e.substring(n, t.start)) || Ar.test(e.substring(t.endExclusive, s));
	}
	function j0(e, t, n, r, s, i, o) {
		const l = bt(e.lineRangeMapping.original.startLineNumber, e.lineRangeMapping.original.endLineNumberExclusive, t, i), u = bt(e.lineRangeMapping.modified.startLineNumber, e.lineRangeMapping.modified.endLineNumberExclusive, n, o), c = [];
		for (const m of e.changes) if (m.innerChanges && m.innerChanges.length > 0) for (const g of m.innerChanges) {
			const f = wn(g.originalRange, t, r, i), d = wn(g.modifiedRange, n, s, o);
			c.push(new Re(new H(f.start - l.start, f.endExclusive - l.start), n.substring(d.start, d.endExclusive)));
		}
		else {
			const g = bt(m.original.startLineNumber, m.original.endLineNumberExclusive, t, i), f = bt(m.modified.startLineNumber, m.modified.endLineNumberExclusive, n, o);
			c.push(new Re(new H(g.start - l.start, g.endExclusive - l.start), n.substring(f.start, f.endExclusive)));
		}
		const h = G0(Ge.of(c), t.substring(l.start, l.endExclusive), n.substring(u.start, u.endExclusive));
		return new U0(new $0(l, u), h);
	}
	function G0(e, t, n) {
		const r = e.apply(t);
		if (r === n) return e;
		const s = [...e.replacements], i = s[s.length - 1], o = i !== void 0 && i.range.endExclusive === t.length;
		r + `
` === n ? o ? s[s.length - 1] = new Re(i.range, i.newText + `
`) : s.push(new Re(H.ofStartAndLength(t.length, 0), `
`)) : r === n + `
` && (o && i.newText.endsWith(`
`) ? s[s.length - 1] = new Re(i.range, i.newText.slice(0, -1)) : o || s.push(new Re(new H(t.length - 1, t.length), "")));
		const l = Ge.of(Ge.of(s).normalize().replacements.filter((u) => t.substring(u.range.start, u.range.endExclusive) !== u.newText));
		return l.apply(t) === n ? l : Ge.single(new Re(H.ofLength(t.length), n));
	}
	function Y1(e) {
		const t = new Array(e.length + 1);
		t[0] = 0;
		for (let n = 0; n < e.length; n++) t[n + 1] = t[n] + e[n].length + 1;
		return t;
	}
	function bt(e, t, n, r) {
		return new H(bn(e, 1, n, r), bn(t, 1, n, r));
	}
	function wn(e, t, n, r) {
		return new H(bn(e.startLineNumber, e.startColumn, t, r), bn(e.endLineNumber, e.endColumn, t, r));
	}
	function bn(e, t, n, r) {
		if (e <= 0) return 0;
		if (e > r.length) return n.length;
		const s = r[e - 1] + (t - 1);
		return Math.min(Math.max(s, 0), n.length);
	}
	function X0(e = {}) {
		return new Q0(e.algorithm);
	}
	var Q0 = class {
		constructor(e) {
			C(this, "_algorithm", void 0), C(this, "_impl", new q0()), this._algorithm = e;
		}
		computeDiff(e, t, n) {
			const r = e.split(`
`), s = t.split(`
`), i = {
				maxComputationTimeMs: n?.maxComputationTimeMs ?? 0,
				computeMoves: n?.computeMoves ?? !1,
				extendToSubwords: n?.extendToSubwords ?? !1
			}, o = this._impl.computeDiff(r, s, i);
			return this._algorithm, z0(o, e, t, r, s);
		}
	};
	let Mr;
	function Y0() {
		return Mr || (Mr = Promise.resolve({ createDiffComputer: async () => X0() })), Mr;
	}
	const J1 = /* @__PURE__ */ new Map();
	function Z1(e) {
		let t = J1.get(e);
		return t || (t = Y0().then((n) => J0(n, e)), J1.set(e, t)), t;
	}
	async function J0(e, t) {
		return new Z0(await e.createDiffComputer({ useWasm: t }));
	}
	var Z0 = class {
		constructor(e) {
			this._computer = e;
		}
		computeDiff(e, t, n) {
			const r = new cn(e.join(`
`)), s = new cn(t.join(`
`)), i = this._computer.computeDiff(r.value, s.value, {
				maxComputationTimeMs: n.maxComputationTimeMs,
				computeMoves: n.computeMoves,
				extendToSubwords: n.extendToSubwords
			}), o = r.getTransformer(), l = s.getTransformer(), u = [];
			let c = 0;
			for (const g of i.edits.replacements) {
				const f = new V(g.range.start, g.range.endExclusive), d = new V(g.range.start + c, g.range.start + c + g.newText.length);
				c += g.newText.length - f.length, !(n.ignoreTrimWhitespace && g.data.isTrimWhitespaceChange) && u.push(new we(o.getRange(f), l.getRange(d)));
			}
			const h = mn(u, r, s), m = [];
			if (n.computeMoves) for (const g of i.moves) {
				const f = g.range.original, d = g.range.modified, p = [];
				let y = 0;
				for (const v of g.innerEdit.replacements) {
					const L = new V(f.start + v.range.start, f.start + v.range.endExclusive), b = new V(d.start + v.range.start + y, d.start + v.range.start + y + v.newText.length);
					y += v.newText.length - L.length, p.push(new we(o.getRange(L), l.getRange(b)));
				}
				m.push(new n1(new Oe(K1(o, f), K1(l, d)), mn(p, r, s, !0)));
			}
			return new Tt(h, m, i.hitTimeout);
		}
	};
	function K1(e, t) {
		const n = e.getPosition(t.start), r = e.getPosition(t.endExclusive);
		return new O(n.lineNumber, r.column === 1 ? r.lineNumber : r.lineNumber + 1);
	}
	const Wt = {
		getLegacy: () => new Wl(),
		getDefault: () => new o0(),
		getAdvancedExternal: () => Z1(!1),
		getAdvancedWasm: () => Z1(!0)
	};
	function K0(e, t, n, r) {
		if (e.changes.some((s) => !s.innerChanges)) return "unverified";
		try {
			const s = mt.toTextEdit(e.changes, new ct(n)).normalize().apply(new ct(t));
			if (!r) return s === n.join(`
`) ? "valid" : "invalid";
			const i = s.split(`
`);
			return i.length === n.length && i.every((o, l) => o.trim() === n[l].trim()) ? "valid" : "invalid";
		} catch {
			return "invalid";
		}
	}
	async function eu(e, t) {
		const n = e === "advanced-external" || e === "advanced-wasm";
		let r;
		try {
			r = await t(e);
		} catch (s) {
			if (!n) throw s;
			Ze(s);
		}
		return (s, i, o, l) => {
			const u = (g) => l ? K0(g, s, i, o.ignoreTrimWhitespace) : void 0, c = (g) => {
				const f = Wt.getDefault().computeDiff(s, i, o);
				return {
					result: f,
					validity: u(f),
					fallback: g
				};
			};
			if (!r) return c("error");
			let h;
			try {
				h = r.computeDiff(s, i, o);
			} catch (g) {
				if (!n) throw g;
				return Ze(g), c("error");
			}
			const m = u(h);
			return n && m === "invalid" ? c("invalid") : {
				result: h,
				validity: m,
				fallback: void 0
			};
		};
	}
	var ne;
	function Fe(e, t) {
		const n = Math.pow(10, t);
		return Math.round(e * n) / n;
	}
	var w = class {
		constructor(e, t, n, r = 1) {
			this._rgbaBrand = void 0, this.r = Math.min(255, Math.max(0, e)) | 0, this.g = Math.min(255, Math.max(0, t)) | 0, this.b = Math.min(255, Math.max(0, n)) | 0, this.a = Fe(Math.max(Math.min(1, r), 0), 3);
		}
		static equals(e, t) {
			return e.r === t.r && e.g === t.g && e.b === t.b && e.a === t.a;
		}
	}, Xe = class Yt {
		constructor(t, n, r, s) {
			this._hslaBrand = void 0, this.h = Math.max(Math.min(360, t), 0) | 0, this.s = Fe(Math.max(Math.min(1, n), 0), 3), this.l = Fe(Math.max(Math.min(1, r), 0), 3), this.a = Fe(Math.max(Math.min(1, s), 0), 3);
		}
		static equals(t, n) {
			return t.h === n.h && t.s === n.s && t.l === n.l && t.a === n.a;
		}
		static fromRGBA(t) {
			const n = t.r / 255, r = t.g / 255, s = t.b / 255, i = t.a, o = Math.max(n, r, s), l = Math.min(n, r, s);
			let u = 0, c = 0;
			const h = (l + o) / 2, m = o - l;
			if (m > 0) {
				switch (c = Math.min(h <= .5 ? m / (2 * h) : m / (2 - 2 * h), 1), o) {
					case n:
						u = (r - s) / m + (r < s ? 6 : 0);
						break;
					case r:
						u = (s - n) / m + 2;
						break;
					case s:
						u = (n - r) / m + 4;
						break;
				}
				u *= 60, u = Math.round(u);
			}
			return new Yt(u, c, h, i);
		}
		static _hue2rgb(t, n, r) {
			return r < 0 && (r += 1), r > 1 && (r -= 1), r < 1 / 6 ? t + (n - t) * 6 * r : r < 1 / 2 ? n : r < 2 / 3 ? t + (n - t) * (2 / 3 - r) * 6 : t;
		}
		static toRGBA(t) {
			const n = t.h / 360, { s: r, l: s, a: i } = t;
			let o, l, u;
			if (r === 0) o = l = u = s;
			else {
				const c = s < .5 ? s * (1 + r) : s + r - s * r, h = 2 * s - c;
				o = Yt._hue2rgb(h, c, n + 1 / 3), l = Yt._hue2rgb(h, c, n), u = Yt._hue2rgb(h, c, n - 1 / 3);
			}
			return new w(Math.round(o * 255), Math.round(l * 255), Math.round(u * 255), i);
		}
	}, vn = class Sa {
		constructor(t, n, r, s) {
			this._hsvaBrand = void 0, this.h = Math.max(Math.min(360, t), 0) | 0, this.s = Fe(Math.max(Math.min(1, n), 0), 3), this.v = Fe(Math.max(Math.min(1, r), 0), 3), this.a = Fe(Math.max(Math.min(1, s), 0), 3);
		}
		static equals(t, n) {
			return t.h === n.h && t.s === n.s && t.v === n.v && t.a === n.a;
		}
		static fromRGBA(t) {
			const n = t.r / 255, r = t.g / 255, s = t.b / 255, i = Math.max(n, r, s), o = i - Math.min(n, r, s), l = i === 0 ? 0 : o / i;
			let u;
			return o === 0 ? u = 0 : i === n ? u = ((r - s) / o % 6 + 6) % 6 : i === r ? u = (s - n) / o + 2 : u = (n - r) / o + 4, new Sa(Math.round(u * 60), l, i, t.a);
		}
		static toRGBA(t) {
			const { h: n, s: r, v: s, a: i } = t, o = s * r, l = o * (1 - Math.abs(n / 60 % 2 - 1)), u = s - o;
			let [c, h, m] = [
				0,
				0,
				0
			];
			return n < 60 ? (c = o, h = l) : n < 120 ? (c = l, h = o) : n < 180 ? (h = o, m = l) : n < 240 ? (h = l, m = o) : n < 300 ? (c = l, m = o) : n <= 360 && (c = o, m = l), c = Math.round((c + u) * 255), h = Math.round((h + u) * 255), m = Math.round((m + u) * 255), new w(c, h, m, i);
		}
	}, Ut = class ge {
		static fromHex(t) {
			return ge.Format.CSS.parseHex(t) || ge.red;
		}
		static equals(t, n) {
			return !t && !n ? !0 : !t || !n ? !1 : t.equals(n);
		}
		get hsla() {
			return this._hsla ? this._hsla : Xe.fromRGBA(this.rgba);
		}
		get hsva() {
			return this._hsva ? this._hsva : vn.fromRGBA(this.rgba);
		}
		constructor(t) {
			if (t) if (t instanceof w) this.rgba = t;
			else if (t instanceof Xe) this._hsla = t, this.rgba = Xe.toRGBA(t);
			else if (t instanceof vn) this._hsva = t, this.rgba = vn.toRGBA(t);
			else throw new Error("Invalid color ctor argument");
			else throw new Error("Color needs a value");
		}
		equals(t) {
			return !!t && w.equals(this.rgba, t.rgba) && Xe.equals(this.hsla, t.hsla) && vn.equals(this.hsva, t.hsva);
		}
		getRelativeLuminance() {
			const t = ge._relativeLuminanceForComponent(this.rgba.r), n = ge._relativeLuminanceForComponent(this.rgba.g), r = ge._relativeLuminanceForComponent(this.rgba.b);
			return Fe(.2126 * t + .7152 * n + .0722 * r, 4);
		}
		static _relativeLuminanceForComponent(t) {
			const n = t / 255;
			return n <= .03928 ? n / 12.92 : Math.pow((n + .055) / 1.055, 2.4);
		}
		isLighter() {
			return (this.rgba.r * 299 + this.rgba.g * 587 + this.rgba.b * 114) / 1e3 >= 128;
		}
		isLighterThan(t) {
			return this.getRelativeLuminance() > t.getRelativeLuminance();
		}
		isDarkerThan(t) {
			return this.getRelativeLuminance() < t.getRelativeLuminance();
		}
		lighten(t) {
			return new ge(new Xe(this.hsla.h, this.hsla.s, this.hsla.l + this.hsla.l * t, this.hsla.a));
		}
		darken(t) {
			return new ge(new Xe(this.hsla.h, this.hsla.s, this.hsla.l - this.hsla.l * t, this.hsla.a));
		}
		transparent(t) {
			const { r: n, g: r, b: s, a: i } = this.rgba;
			return new ge(new w(n, r, s, i * t));
		}
		isTransparent() {
			return this.rgba.a === 0;
		}
		isOpaque() {
			return this.rgba.a === 1;
		}
		opposite() {
			return new ge(new w(255 - this.rgba.r, 255 - this.rgba.g, 255 - this.rgba.b, this.rgba.a));
		}
		mix(t, n = .5) {
			const r = Math.min(Math.max(n, 0), 1), s = this.rgba, i = t.rgba, o = s.r + (i.r - s.r) * r, l = s.g + (i.g - s.g) * r, u = s.b + (i.b - s.b) * r, c = s.a + (i.a - s.a) * r;
			return new ge(new w(o, l, u, c));
		}
		makeOpaque(t) {
			if (this.isOpaque() || t.rgba.a !== 1) return this;
			const { r: n, g: r, b: s, a: i } = this.rgba;
			return new ge(new w(t.rgba.r - i * (t.rgba.r - n), t.rgba.g - i * (t.rgba.g - r), t.rgba.b - i * (t.rgba.b - s), 1));
		}
		toString() {
			return this._toString || (this._toString = ge.Format.CSS.format(this)), this._toString;
		}
		toNumber32Bit() {
			return this._toNumber32Bit || (this._toNumber32Bit = (this.rgba.r << 24 | this.rgba.g << 16 | this.rgba.b << 8 | this.rgba.a * 255 << 0) >>> 0), this._toNumber32Bit;
		}
		static getLighterColor(t, n, r) {
			if (t.isLighterThan(n)) return t;
			r = r || .5;
			const s = t.getRelativeLuminance(), i = n.getRelativeLuminance();
			return r = r * (i - s) / i, t.lighten(r);
		}
		static getDarkerColor(t, n, r) {
			if (t.isDarkerThan(n)) return t;
			r = r || .5;
			const s = t.getRelativeLuminance(), i = n.getRelativeLuminance();
			return r = r * (s - i) / s, t.darken(r);
		}
	};
	ne = Ut, ne.white = new ne(new w(255, 255, 255, 1)), ne.black = new ne(new w(0, 0, 0, 1)), ne.red = new ne(new w(255, 0, 0, 1)), ne.blue = new ne(new w(0, 0, 255, 1)), ne.green = new ne(new w(0, 255, 0, 1)), ne.cyan = new ne(new w(0, 255, 255, 1)), ne.lightgrey = new ne(new w(211, 211, 211, 1)), ne.transparent = new ne(new w(0, 0, 0, 0)), (function(e) {
		(function(t) {
			(function(n) {
				function r(p) {
					return p.rgba.a === 1 ? `rgb(${p.rgba.r}, ${p.rgba.g}, ${p.rgba.b})` : e.Format.CSS.formatRGBA(p);
				}
				n.formatRGB = r;
				function s(p) {
					return `rgba(${p.rgba.r}, ${p.rgba.g}, ${p.rgba.b}, ${+p.rgba.a.toFixed(2)})`;
				}
				n.formatRGBA = s;
				function i(p) {
					return p.hsla.a === 1 ? `hsl(${p.hsla.h}, ${Math.round(p.hsla.s * 100)}%, ${Math.round(p.hsla.l * 100)}%)` : e.Format.CSS.formatHSLA(p);
				}
				n.formatHSL = i;
				function o(p) {
					return `hsla(${p.hsla.h}, ${Math.round(p.hsla.s * 100)}%, ${Math.round(p.hsla.l * 100)}%, ${p.hsla.a.toFixed(2)})`;
				}
				n.formatHSLA = o;
				function l(p) {
					const y = p.toString(16);
					return y.length !== 2 ? "0" + y : y;
				}
				function u(p) {
					return `#${l(p.rgba.r)}${l(p.rgba.g)}${l(p.rgba.b)}`;
				}
				n.formatHex = u;
				function c(p, y = !1) {
					return y && p.rgba.a === 1 ? e.Format.CSS.formatHex(p) : `#${l(p.rgba.r)}${l(p.rgba.g)}${l(p.rgba.b)}${l(Math.round(p.rgba.a * 255))}`;
				}
				n.formatHexA = c;
				function h(p) {
					return p.isOpaque() ? e.Format.CSS.formatHex(p) : e.Format.CSS.formatRGBA(p);
				}
				n.format = h;
				function m(p) {
					if (p === "transparent") return e.transparent;
					if (p.startsWith("#")) return f(p);
					if (p.startsWith("rgba(")) {
						const y = p.match(/rgba\((?<r>(?:\+|-)?\d+), *(?<g>(?:\+|-)?\d+), *(?<b>(?:\+|-)?\d+), *(?<a>(?:\+|-)?\d+(\.\d+)?)\)/);
						if (!y) throw new Error("Invalid color format " + p);
						return new e(new w(parseInt(y.groups?.r ?? "0"), parseInt(y.groups?.g ?? "0"), parseInt(y.groups?.b ?? "0"), parseFloat(y.groups?.a ?? "0")));
					}
					if (p.startsWith("rgb(")) {
						const y = p.match(/rgb\((?<r>(?:\+|-)?\d+), *(?<g>(?:\+|-)?\d+), *(?<b>(?:\+|-)?\d+)\)/);
						if (!y) throw new Error("Invalid color format " + p);
						return new e(new w(parseInt(y.groups?.r ?? "0"), parseInt(y.groups?.g ?? "0"), parseInt(y.groups?.b ?? "0")));
					}
					return g(p);
				}
				n.parse = m;
				function g(p) {
					switch (p) {
						case "aliceblue": return new e(new w(240, 248, 255, 1));
						case "antiquewhite": return new e(new w(250, 235, 215, 1));
						case "aqua": return new e(new w(0, 255, 255, 1));
						case "aquamarine": return new e(new w(127, 255, 212, 1));
						case "azure": return new e(new w(240, 255, 255, 1));
						case "beige": return new e(new w(245, 245, 220, 1));
						case "bisque": return new e(new w(255, 228, 196, 1));
						case "black": return new e(new w(0, 0, 0, 1));
						case "blanchedalmond": return new e(new w(255, 235, 205, 1));
						case "blue": return new e(new w(0, 0, 255, 1));
						case "blueviolet": return new e(new w(138, 43, 226, 1));
						case "brown": return new e(new w(165, 42, 42, 1));
						case "burlywood": return new e(new w(222, 184, 135, 1));
						case "cadetblue": return new e(new w(95, 158, 160, 1));
						case "chartreuse": return new e(new w(127, 255, 0, 1));
						case "chocolate": return new e(new w(210, 105, 30, 1));
						case "coral": return new e(new w(255, 127, 80, 1));
						case "cornflowerblue": return new e(new w(100, 149, 237, 1));
						case "cornsilk": return new e(new w(255, 248, 220, 1));
						case "crimson": return new e(new w(220, 20, 60, 1));
						case "cyan": return new e(new w(0, 255, 255, 1));
						case "darkblue": return new e(new w(0, 0, 139, 1));
						case "darkcyan": return new e(new w(0, 139, 139, 1));
						case "darkgoldenrod": return new e(new w(184, 134, 11, 1));
						case "darkgray": return new e(new w(169, 169, 169, 1));
						case "darkgreen": return new e(new w(0, 100, 0, 1));
						case "darkgrey": return new e(new w(169, 169, 169, 1));
						case "darkkhaki": return new e(new w(189, 183, 107, 1));
						case "darkmagenta": return new e(new w(139, 0, 139, 1));
						case "darkolivegreen": return new e(new w(85, 107, 47, 1));
						case "darkorange": return new e(new w(255, 140, 0, 1));
						case "darkorchid": return new e(new w(153, 50, 204, 1));
						case "darkred": return new e(new w(139, 0, 0, 1));
						case "darksalmon": return new e(new w(233, 150, 122, 1));
						case "darkseagreen": return new e(new w(143, 188, 143, 1));
						case "darkslateblue": return new e(new w(72, 61, 139, 1));
						case "darkslategray": return new e(new w(47, 79, 79, 1));
						case "darkslategrey": return new e(new w(47, 79, 79, 1));
						case "darkturquoise": return new e(new w(0, 206, 209, 1));
						case "darkviolet": return new e(new w(148, 0, 211, 1));
						case "deeppink": return new e(new w(255, 20, 147, 1));
						case "deepskyblue": return new e(new w(0, 191, 255, 1));
						case "dimgray": return new e(new w(105, 105, 105, 1));
						case "dimgrey": return new e(new w(105, 105, 105, 1));
						case "dodgerblue": return new e(new w(30, 144, 255, 1));
						case "firebrick": return new e(new w(178, 34, 34, 1));
						case "floralwhite": return new e(new w(255, 250, 240, 1));
						case "forestgreen": return new e(new w(34, 139, 34, 1));
						case "fuchsia": return new e(new w(255, 0, 255, 1));
						case "gainsboro": return new e(new w(220, 220, 220, 1));
						case "ghostwhite": return new e(new w(248, 248, 255, 1));
						case "gold": return new e(new w(255, 215, 0, 1));
						case "goldenrod": return new e(new w(218, 165, 32, 1));
						case "gray": return new e(new w(128, 128, 128, 1));
						case "green": return new e(new w(0, 128, 0, 1));
						case "greenyellow": return new e(new w(173, 255, 47, 1));
						case "grey": return new e(new w(128, 128, 128, 1));
						case "honeydew": return new e(new w(240, 255, 240, 1));
						case "hotpink": return new e(new w(255, 105, 180, 1));
						case "indianred": return new e(new w(205, 92, 92, 1));
						case "indigo": return new e(new w(75, 0, 130, 1));
						case "ivory": return new e(new w(255, 255, 240, 1));
						case "khaki": return new e(new w(240, 230, 140, 1));
						case "lavender": return new e(new w(230, 230, 250, 1));
						case "lavenderblush": return new e(new w(255, 240, 245, 1));
						case "lawngreen": return new e(new w(124, 252, 0, 1));
						case "lemonchiffon": return new e(new w(255, 250, 205, 1));
						case "lightblue": return new e(new w(173, 216, 230, 1));
						case "lightcoral": return new e(new w(240, 128, 128, 1));
						case "lightcyan": return new e(new w(224, 255, 255, 1));
						case "lightgoldenrodyellow": return new e(new w(250, 250, 210, 1));
						case "lightgray": return new e(new w(211, 211, 211, 1));
						case "lightgreen": return new e(new w(144, 238, 144, 1));
						case "lightgrey": return new e(new w(211, 211, 211, 1));
						case "lightpink": return new e(new w(255, 182, 193, 1));
						case "lightsalmon": return new e(new w(255, 160, 122, 1));
						case "lightseagreen": return new e(new w(32, 178, 170, 1));
						case "lightskyblue": return new e(new w(135, 206, 250, 1));
						case "lightslategray": return new e(new w(119, 136, 153, 1));
						case "lightslategrey": return new e(new w(119, 136, 153, 1));
						case "lightsteelblue": return new e(new w(176, 196, 222, 1));
						case "lightyellow": return new e(new w(255, 255, 224, 1));
						case "lime": return new e(new w(0, 255, 0, 1));
						case "limegreen": return new e(new w(50, 205, 50, 1));
						case "linen": return new e(new w(250, 240, 230, 1));
						case "magenta": return new e(new w(255, 0, 255, 1));
						case "maroon": return new e(new w(128, 0, 0, 1));
						case "mediumaquamarine": return new e(new w(102, 205, 170, 1));
						case "mediumblue": return new e(new w(0, 0, 205, 1));
						case "mediumorchid": return new e(new w(186, 85, 211, 1));
						case "mediumpurple": return new e(new w(147, 112, 219, 1));
						case "mediumseagreen": return new e(new w(60, 179, 113, 1));
						case "mediumslateblue": return new e(new w(123, 104, 238, 1));
						case "mediumspringgreen": return new e(new w(0, 250, 154, 1));
						case "mediumturquoise": return new e(new w(72, 209, 204, 1));
						case "mediumvioletred": return new e(new w(199, 21, 133, 1));
						case "midnightblue": return new e(new w(25, 25, 112, 1));
						case "mintcream": return new e(new w(245, 255, 250, 1));
						case "mistyrose": return new e(new w(255, 228, 225, 1));
						case "moccasin": return new e(new w(255, 228, 181, 1));
						case "navajowhite": return new e(new w(255, 222, 173, 1));
						case "navy": return new e(new w(0, 0, 128, 1));
						case "oldlace": return new e(new w(253, 245, 230, 1));
						case "olive": return new e(new w(128, 128, 0, 1));
						case "olivedrab": return new e(new w(107, 142, 35, 1));
						case "orange": return new e(new w(255, 165, 0, 1));
						case "orangered": return new e(new w(255, 69, 0, 1));
						case "orchid": return new e(new w(218, 112, 214, 1));
						case "palegoldenrod": return new e(new w(238, 232, 170, 1));
						case "palegreen": return new e(new w(152, 251, 152, 1));
						case "paleturquoise": return new e(new w(175, 238, 238, 1));
						case "palevioletred": return new e(new w(219, 112, 147, 1));
						case "papayawhip": return new e(new w(255, 239, 213, 1));
						case "peachpuff": return new e(new w(255, 218, 185, 1));
						case "peru": return new e(new w(205, 133, 63, 1));
						case "pink": return new e(new w(255, 192, 203, 1));
						case "plum": return new e(new w(221, 160, 221, 1));
						case "powderblue": return new e(new w(176, 224, 230, 1));
						case "purple": return new e(new w(128, 0, 128, 1));
						case "rebeccapurple": return new e(new w(102, 51, 153, 1));
						case "red": return new e(new w(255, 0, 0, 1));
						case "rosybrown": return new e(new w(188, 143, 143, 1));
						case "royalblue": return new e(new w(65, 105, 225, 1));
						case "saddlebrown": return new e(new w(139, 69, 19, 1));
						case "salmon": return new e(new w(250, 128, 114, 1));
						case "sandybrown": return new e(new w(244, 164, 96, 1));
						case "seagreen": return new e(new w(46, 139, 87, 1));
						case "seashell": return new e(new w(255, 245, 238, 1));
						case "sienna": return new e(new w(160, 82, 45, 1));
						case "silver": return new e(new w(192, 192, 192, 1));
						case "skyblue": return new e(new w(135, 206, 235, 1));
						case "slateblue": return new e(new w(106, 90, 205, 1));
						case "slategray": return new e(new w(112, 128, 144, 1));
						case "slategrey": return new e(new w(112, 128, 144, 1));
						case "snow": return new e(new w(255, 250, 250, 1));
						case "springgreen": return new e(new w(0, 255, 127, 1));
						case "steelblue": return new e(new w(70, 130, 180, 1));
						case "tan": return new e(new w(210, 180, 140, 1));
						case "teal": return new e(new w(0, 128, 128, 1));
						case "thistle": return new e(new w(216, 191, 216, 1));
						case "tomato": return new e(new w(255, 99, 71, 1));
						case "turquoise": return new e(new w(64, 224, 208, 1));
						case "violet": return new e(new w(238, 130, 238, 1));
						case "wheat": return new e(new w(245, 222, 179, 1));
						case "white": return new e(new w(255, 255, 255, 1));
						case "whitesmoke": return new e(new w(245, 245, 245, 1));
						case "yellow": return new e(new w(255, 255, 0, 1));
						case "yellowgreen": return new e(new w(154, 205, 50, 1));
						default: return null;
					}
				}
				function f(p) {
					const y = p.length;
					if (y === 0 || p.charCodeAt(0) !== 35) return null;
					if (y === 7) return new e(new w(16 * d(p.charCodeAt(1)) + d(p.charCodeAt(2)), 16 * d(p.charCodeAt(3)) + d(p.charCodeAt(4)), 16 * d(p.charCodeAt(5)) + d(p.charCodeAt(6)), 1));
					if (y === 9) return new e(new w(16 * d(p.charCodeAt(1)) + d(p.charCodeAt(2)), 16 * d(p.charCodeAt(3)) + d(p.charCodeAt(4)), 16 * d(p.charCodeAt(5)) + d(p.charCodeAt(6)), (16 * d(p.charCodeAt(7)) + d(p.charCodeAt(8))) / 255));
					if (y === 4) {
						const v = d(p.charCodeAt(1)), L = d(p.charCodeAt(2)), b = d(p.charCodeAt(3));
						return new e(new w(16 * v + v, 16 * L + L, 16 * b + b));
					}
					if (y === 5) {
						const v = d(p.charCodeAt(1)), L = d(p.charCodeAt(2)), b = d(p.charCodeAt(3)), x = d(p.charCodeAt(4));
						return new e(new w(16 * v + v, 16 * L + L, 16 * b + b, (16 * x + x) / 255));
					}
					return null;
				}
				n.parseHex = f;
				function d(p) {
					switch (p) {
						case 48: return 0;
						case 49: return 1;
						case 50: return 2;
						case 51: return 3;
						case 52: return 4;
						case 53: return 5;
						case 54: return 6;
						case 55: return 7;
						case 56: return 8;
						case 57: return 9;
						case 97: return 10;
						case 65: return 10;
						case 98: return 11;
						case 66: return 11;
						case 99: return 12;
						case 67: return 12;
						case 100: return 13;
						case 68: return 13;
						case 101: return 14;
						case 69: return 14;
						case 102: return 15;
						case 70: return 15;
					}
					return 0;
				}
			})(t.CSS || (t.CSS = {}));
		})(e.Format || (e.Format = {}));
	})(Ut || (Ut = {}));
	function ea(e) {
		const t = [];
		for (const n of e) {
			const r = Number(n);
			(r || r === 0 && n.replace(/\s/g, "") !== "") && t.push(r);
		}
		return t;
	}
	function kr(e, t, n, r) {
		return {
			red: e / 255,
			blue: n / 255,
			green: t / 255,
			alpha: r
		};
	}
	function Ht(e, t) {
		const n = t.index, r = t[0].length;
		if (n === void 0) return;
		const s = e.positionAt(n);
		return {
			startLineNumber: s.lineNumber,
			startColumn: s.column,
			endLineNumber: s.lineNumber,
			endColumn: s.column + r
		};
	}
	function tu(e, t) {
		if (!e) return;
		const n = Ut.Format.CSS.parseHex(t);
		if (n) return {
			range: e,
			color: kr(n.rgba.r, n.rgba.g, n.rgba.b, n.rgba.a)
		};
	}
	function ta(e, t, n) {
		if (!e || t.length !== 1) return;
		const r = ea(t[0].values());
		return {
			range: e,
			color: kr(r[0], r[1], r[2], n ? r[3] : 1)
		};
	}
	function na(e, t, n) {
		if (!e || t.length !== 1) return;
		const r = ea(t[0].values()), s = new Ut(new Xe(r[0], r[1] / 100, r[2] / 100, n ? r[3] : 1));
		return {
			range: e,
			color: kr(s.rgba.r, s.rgba.g, s.rgba.b, s.rgba.a)
		};
	}
	function zt(e, t) {
		return typeof e == "string" ? [...e.matchAll(t)] : e.findMatches(t);
	}
	function nu(e) {
		const t = [], n = zt(e, /\b(rgb|rgba|hsl|hsla)(\([0-9\s,.\%\/]*\))|^(#)([A-Fa-f0-9]{3})(?=[\s'";,)]|$)|^(#)([A-Fa-f0-9]{4})(?=[\s'";,)]|$)|^(#)([A-Fa-f0-9]{6})(?=[\s'";,)]|$)|^(#)([A-Fa-f0-9]{8})(?=[\s'";,)]|$)|(?<=['"\s])(#)([A-Fa-f0-9]{3})(?=[\s'";,)]|$)|(?<=['"\s])(#)([A-Fa-f0-9]{4})(?=[\s'";,)]|$)|(?<=['"\s])(#)([A-Fa-f0-9]{6})(?=[\s'";,)]|$)|(?<=['"\s])(#)([A-Fa-f0-9]{8})(?=[\s'";,)]|$)/gm);
		if (n.length > 0) for (const r of n) {
			const s = r.filter((u) => u !== void 0), i = s[1], o = s[2];
			if (!o) continue;
			let l;
			i === "rgb" ? l = ta(Ht(e, r), zt(o, /^\(\s*(25[0-5]|2[0-4][0-9]|1[0-9]{2}|[1-9][0-9]|[0-9])\s*[\s,]\s*(25[0-5]|2[0-4][0-9]|1[0-9]{2}|[1-9][0-9]|[0-9])\s*[\s,]\s*(25[0-5]|2[0-4][0-9]|1[0-9]{2}|[1-9][0-9]|[0-9])\s*\)$/gm), !1) : i === "rgba" ? l = ta(Ht(e, r), zt(o, /^\(\s*(25[0-5]|2[0-4][0-9]|1[0-9]{2}|[1-9][0-9]|[0-9])\s*[\s,]\s*(25[0-5]|2[0-4][0-9]|1[0-9]{2}|[1-9][0-9]|[0-9])\s*[\s,]\s*(25[0-5]|2[0-4][0-9]|1[0-9]{2}|[1-9][0-9]|[0-9])\s*(?:[\s,]|[\s]*\/)\s*(0[.][0-9]+|[.][0-9]+|[01][.]|[01])\s*\)$/gm), !0) : i === "hsl" ? l = na(Ht(e, r), zt(o, /^\(\s*((?:360(?:\.0+)?|(?:36[0]|3[0-5][0-9]|[12][0-9][0-9]|[1-9]?[0-9])(?:\.\d+)?))\s*[\s,]\s*(100(?:\.0+)?|\d{1,2}[.]\d*|\d{1,2})%\s*[\s,]\s*(100(?:\.0+)?|\d{1,2}[.]\d*|\d{1,2})%\s*\)$/gm), !1) : i === "hsla" ? l = na(Ht(e, r), zt(o, /^\(\s*((?:360(?:\.0+)?|(?:36[0]|3[0-5][0-9]|[12][0-9][0-9]|[1-9]?[0-9])(?:\.\d+)?))\s*[\s,]\s*(100(?:\.0+)?|\d{1,2}[.]\d*|\d{1,2})%\s*[\s,]\s*(100(?:\.0+)?|\d{1,2}[.]\d*|\d{1,2})%\s*(?:[\s,]|[\s]*\/)\s*(0[.][0-9]+|[.][0-9]+|[01][.]0*|[01])\s*\)$/gm), !0) : i === "#" && (l = tu(Ht(e, r), i + o)), l && t.push(l);
		}
		return t;
	}
	function ru(e) {
		return !e || typeof e.getValue != "function" || typeof e.positionAt != "function" ? [] : nu(e);
	}
	const su = /^-+|-+$/g, ra = 100, iu = 5;
	function au(e, t) {
		let n = [];
		if (t.findRegionSectionHeaders && t.foldingRules?.markers) {
			const r = ou(e, t);
			n = n.concat(r);
		}
		if (t.findMarkSectionHeaders) {
			const r = lu(e, t);
			n = n.concat(r);
		}
		return n;
	}
	function ou(e, t) {
		const n = [], r = e.getLineCount(), s = t.foldingRules.markers.start, i = new RegExp(s.source, s.flags.replace(/[dgy]/g, "") + "d");
		for (let o = 1; o <= r; o++) {
			const l = e.getLineContent(o), u = i.exec(l);
			if (u) {
				const [c, h] = u.indices?.groups?.label ?? [u.index + u[0].length, l.length], m = {
					startLineNumber: o,
					startColumn: c + 1,
					endLineNumber: o,
					endColumn: h + 1
				};
				if (m.endColumn > m.startColumn) {
					const g = {
						range: m,
						...hu(l.substring(c, h)),
						shouldBeInComments: !1
					};
					(g.text || g.hasSeparatorLine) && n.push(g);
				}
			}
		}
		return n;
	}
	function lu(e, t) {
		const n = [], r = e.getLineCount();
		if (!t.markSectionHeaderRegex || t.markSectionHeaderRegex.trim() === "") return n;
		const s = bl(t.markSectionHeaderRegex), i = new RegExp(t.markSectionHeaderRegex, `gdm${s ? "s" : ""}`);
		if (lo(i)) return n;
		for (let o = 1; o <= r; o += ra - iu) {
			const l = Math.min(o + ra - 1, r), u = [];
			for (let m = o; m <= l; m++) u.push(e.getLineContent(m));
			const c = u.join(`
`);
			i.lastIndex = 0;
			let h;
			for (; (h = i.exec(c)) !== null;) {
				const m = c.substring(0, h.index), g = (m.match(/\n/g) || []).length, f = o + g, d = h[0].split(`
`), p = d.length, y = f + p - 1, v = m.lastIndexOf(`
`) + 1, L = h.index - v + 1, b = d[d.length - 1], x = {
					startLineNumber: f,
					startColumn: L,
					endLineNumber: y,
					endColumn: p === 1 ? L + h[0].length : b.length + 1
				};
				let N = (h.groups ?? {}).label ?? "", R = (h.groups ?? {}).separator ?? "";
				const { blockCommentStartToken: _, blockCommentEndToken: S } = t;
				if (_ && S) {
					const $ = h.indices?.groups?.separator, A = h.indices?.groups?.label, re = Math.min($?.[0] ?? Number.MAX_SAFE_INTEGER, A?.[0] ?? Number.MAX_SAFE_INTEGER, h.index + h[0].length), k = re === 0 ? 0 : c.lastIndexOf(`
`, re - 1) + 1;
					if (uu(c.substring(k, re), _, S)) {
						const E = !!$ && !!A && $[1] === A[0];
						({label: N, separator: R} = cu(N, R, S, E));
					}
				}
				const M = {
					range: x,
					text: N,
					hasSeparatorLine: R !== "",
					shouldBeInComments: !0
				};
				(M.text || M.hasSeparatorLine) && (n.length === 0 || n[n.length - 1].range.endLineNumber < M.range.startLineNumber) && n.push(M), i.lastIndex = h.index + h[0].length;
			}
		}
		return n;
	}
	function uu(e, t, n) {
		let r = !1;
		for (let s = 0; s < e.length;) {
			const i = r ? n : t, o = e.indexOf(i, s);
			if (o === -1) break;
			r = !r, s = o + i.length;
		}
		return r;
	}
	function cu(e, t, n, r) {
		const s = e.trimEnd();
		if (s.endsWith(n)) return {
			label: s.substring(0, s.length - n.length).trimEnd(),
			separator: t
		};
		const i = t + s;
		if (r && s.length < n.length && i.endsWith(n)) {
			const o = i.substring(0, i.length - n.length);
			return {
				label: "",
				separator: o.trim() ? o : ""
			};
		}
		return {
			label: e,
			separator: t
		};
	}
	function hu(e) {
		e = e.trim();
		const t = e.startsWith("-");
		return e = e.replace(su, ""), {
			text: e,
			hasSeparatorLine: t
		};
	}
	var Tr;
	let sa;
	(function() {
		const e = globalThis;
		typeof e.requestIdleCallback != "function" || e.cancelIdleCallback;
	})();
	var ia = class {
		get isRejected() {
			return this.outcome?.outcome === 1;
		}
		get isSettled() {
			return !!this.outcome;
		}
		constructor() {
			this.p = new Promise((e, t) => {
				this.completeCallback = e, this.errorCallback = t;
			});
		}
		complete(e) {
			return this.isSettled ? Promise.resolve() : new Promise((t) => {
				this.completeCallback(e), this.outcome = {
					outcome: 0,
					value: e
				}, t();
			});
		}
		error(e) {
			return this.isSettled ? Promise.resolve() : new Promise((t) => {
				this.errorCallback(e), this.outcome = {
					outcome: 1,
					value: e
				}, t();
			});
		}
		cancel() {
			return this.error(new Nt());
		}
	}, aa;
	(function(e) {
		async function t(r) {
			let s;
			const i = await Promise.all(r.map((o) => o.then((l) => l, (l) => {
				s || (s = l);
			})));
			if (typeof s < "u") throw s;
			return i;
		}
		e.settled = t;
		function n(r) {
			return new Promise(async (s, i) => {
				try {
					await r(s, i);
				} catch (o) {
					i(o);
				}
			});
		}
		e.withAsyncBody = n;
	})(aa || (aa = {}));
	var fu = class {
		constructor() {
			this._unsatisfiedConsumers = [], this._unconsumedValues = [];
		}
		get hasFinalValue() {
			return !!this._finalValue;
		}
		produce(e) {
			if (this._ensureNoFinalValue(), this._unsatisfiedConsumers.length > 0) {
				const t = this._unsatisfiedConsumers.shift();
				this._resolveOrRejectDeferred(t, e);
			} else this._unconsumedValues.push(e);
		}
		produceFinal(e) {
			this._ensureNoFinalValue(), this._finalValue = e;
			for (const t of this._unsatisfiedConsumers) this._resolveOrRejectDeferred(t, e);
			this._unsatisfiedConsumers.length = 0;
		}
		_ensureNoFinalValue() {
			if (this._finalValue) throw new K("ProducerConsumer: cannot produce after final value has been set");
		}
		_resolveOrRejectDeferred(e, t) {
			t.ok ? e.complete(t.value) : e.error(t.error);
		}
		consume() {
			if (this._unconsumedValues.length > 0 || this._finalValue) {
				const e = this._unconsumedValues.length > 0 ? this._unconsumedValues.shift() : this._finalValue;
				return e.ok ? Promise.resolve(e.value) : Promise.reject(e.error);
			} else {
				const e = new ia();
				return this._unsatisfiedConsumers.push(e), e.p;
			}
		}
	};
	sa = Symbol.asyncIterator;
	Tr = class de {
		constructor(t, n) {
			this._onReturn = n, this._producerConsumer = new fu(), this._iterator = {
				next: () => this._producerConsumer.consume(),
				return: () => (this._onReturn?.(), Promise.resolve({
					done: !0,
					value: void 0
				})),
				throw: async (r) => (this._finishError(r), {
					done: !0,
					value: void 0
				})
			}, queueMicrotask(async () => {
				const r = t({
					emitOne: (s) => this._producerConsumer.produce({
						ok: !0,
						value: {
							done: !1,
							value: s
						}
					}),
					emitMany: (s) => {
						for (const i of s) this._producerConsumer.produce({
							ok: !0,
							value: {
								done: !1,
								value: i
							}
						});
					},
					reject: (s) => this._finishError(s)
				});
				if (!this._producerConsumer.hasFinalValue) try {
					await r, this._finishOk();
				} catch (s) {
					this._finishError(s);
				}
			});
		}
		static fromArray(t) {
			return new de((n) => {
				n.emitMany(t);
			});
		}
		static fromPromise(t) {
			return new de(async (n) => {
				n.emitMany(await t);
			});
		}
		static fromPromisesResolveOrder(t) {
			return new de(async (n) => {
				await Promise.all(t.map(async (r) => n.emitOne(await r)));
			});
		}
		static merge(t) {
			return new de(async (n) => {
				await Promise.all(t.map(async (r) => {
					for await (const s of r) n.emitOne(s);
				}));
			});
		}
		static map(t, n) {
			return new de(async (r) => {
				for await (const s of t) r.emitOne(n(s));
			});
		}
		static tee(t) {
			let n, r;
			const s = new ia(), i = async () => {
				if (!(!n || !r)) try {
					for await (const o of t) n.emitOne(o), r.emitOne(o);
				} catch (o) {
					n.reject(o), r.reject(o);
				} finally {
					s.complete();
				}
			};
			return [new de(async (o) => (n = o, i(), s.p)), new de(async (o) => (r = o, i(), s.p))];
		}
		map(t) {
			return de.map(this, t);
		}
		static coalesce(t) {
			return de.filter(t, (n) => !!n);
		}
		coalesce() {
			return de.coalesce(this);
		}
		static filter(t, n) {
			return new de(async (r) => {
				for await (const s of t) n(s) && r.emitOne(s);
			});
		}
		filter(t) {
			return de.filter(this, t);
		}
		_finishOk() {
			this._producerConsumer.hasFinalValue || this._producerConsumer.produceFinal({
				ok: !0,
				value: {
					done: !0,
					value: void 0
				}
			});
		}
		_finishError(t) {
			this._producerConsumer.hasFinalValue || this._producerConsumer.produceFinal({
				ok: !1,
				error: t
			});
		}
		[sa]() {
			return this._iterator;
		}
	}, Tr.EMPTY = Tr.fromArray([]);
	var du = class {
		constructor(e) {
			this.values = e, this.prefixSum = new Uint32Array(e.length), this.prefixSumValidIndex = /* @__PURE__ */ new Int32Array(1), this.prefixSumValidIndex[0] = -1;
		}
		insertValues(e, t) {
			e = st(e);
			const n = this.values, r = this.prefixSum, s = t.length;
			return s === 0 ? !1 : (this.values = new Uint32Array(n.length + s), this.values.set(n.subarray(0, e), 0), this.values.set(n.subarray(e), e + s), this.values.set(t, e), e - 1 < this.prefixSumValidIndex[0] && (this.prefixSumValidIndex[0] = e - 1), this.prefixSum = new Uint32Array(this.values.length), this.prefixSumValidIndex[0] >= 0 && this.prefixSum.set(r.subarray(0, this.prefixSumValidIndex[0] + 1)), !0);
		}
		setValue(e, t) {
			return e = st(e), t = st(t), this.values[e] === t ? !1 : (this.values[e] = t, e - 1 < this.prefixSumValidIndex[0] && (this.prefixSumValidIndex[0] = e - 1), !0);
		}
		removeValues(e, t) {
			e = st(e), t = st(t);
			const n = this.values, r = this.prefixSum;
			if (e >= n.length) return !1;
			const s = n.length - e;
			return t >= s && (t = s), t === 0 ? !1 : (this.values = new Uint32Array(n.length - t), this.values.set(n.subarray(0, e), 0), this.values.set(n.subarray(e + t), e), this.prefixSum = new Uint32Array(this.values.length), e - 1 < this.prefixSumValidIndex[0] && (this.prefixSumValidIndex[0] = e - 1), this.prefixSumValidIndex[0] >= 0 && this.prefixSum.set(r.subarray(0, this.prefixSumValidIndex[0] + 1)), !0);
		}
		getTotalSum() {
			return this.values.length === 0 ? 0 : this._getPrefixSum(this.values.length - 1);
		}
		getPrefixSum(e) {
			return e < 0 ? 0 : (e = st(e), this._getPrefixSum(e));
		}
		_getPrefixSum(e) {
			if (e <= this.prefixSumValidIndex[0]) return this.prefixSum[e];
			let t = this.prefixSumValidIndex[0] + 1;
			t === 0 && (this.prefixSum[0] = this.values[0], t++), e >= this.values.length && (e = this.values.length - 1);
			for (let n = t; n <= e; n++) this.prefixSum[n] = this.prefixSum[n - 1] + this.values[n];
			return this.prefixSumValidIndex[0] = Math.max(this.prefixSumValidIndex[0], e), this.prefixSum[e];
		}
		getIndexOf(e) {
			e = Math.floor(e), this.getTotalSum();
			let t = 0, n = this.values.length - 1, r = 0, s = 0, i = 0;
			for (; t <= n;) if (r = t + (n - t) / 2 | 0, s = this.prefixSum[r], i = s - this.values[r], e < i) n = r - 1;
			else if (e >= s) t = r + 1;
			else break;
			return new pu(r, e - i);
		}
	}, pu = class {
		constructor(e, t) {
			this.index = e, this.remainder = t, this._prefixSumIndexOfResultBrand = void 0, this.index = e, this.remainder = t;
		}
	}, wu = class {
		constructor(e, t, n, r) {
			this._uri = e, this._lines = t, this._eol = n, this._versionId = r, this._lineStarts = null, this._cachedTextValue = null;
		}
		dispose() {
			this._lines.length = 0;
		}
		get version() {
			return this._versionId;
		}
		getText() {
			return this._cachedTextValue === null && (this._cachedTextValue = this._lines.join(this._eol)), this._cachedTextValue;
		}
		onEvents(e) {
			e.eol && e.eol !== this._eol && (this._eol = e.eol, this._lineStarts = null);
			const t = e.changes;
			for (const n of t) this._acceptDeleteRange(n.range), this._acceptInsertText(new z(n.range.startLineNumber, n.range.startColumn), n.text);
			this._versionId = e.versionId, this._cachedTextValue = null;
		}
		_ensureLineStarts() {
			if (!this._lineStarts) {
				const e = this._eol.length, t = this._lines.length, n = new Uint32Array(t);
				for (let r = 0; r < t; r++) n[r] = this._lines[r].length + e;
				this._lineStarts = new du(n);
			}
		}
		_setLineText(e, t) {
			this._lines[e] = t, this._lineStarts && this._lineStarts.setValue(e, this._lines[e].length + this._eol.length);
		}
		_acceptDeleteRange(e) {
			if (e.startLineNumber === e.endLineNumber) {
				if (e.startColumn === e.endColumn) return;
				this._setLineText(e.startLineNumber - 1, this._lines[e.startLineNumber - 1].substring(0, e.startColumn - 1) + this._lines[e.startLineNumber - 1].substring(e.endColumn - 1));
				return;
			}
			this._setLineText(e.startLineNumber - 1, this._lines[e.startLineNumber - 1].substring(0, e.startColumn - 1) + this._lines[e.endLineNumber - 1].substring(e.endColumn - 1)), this._lines.splice(e.startLineNumber, e.endLineNumber - e.startLineNumber), this._lineStarts && this._lineStarts.removeValues(e.startLineNumber, e.endLineNumber - e.startLineNumber);
		}
		_acceptInsertText(e, t) {
			if (t.length === 0) return;
			const n = uo(t);
			if (n.length === 1) {
				this._setLineText(e.lineNumber - 1, this._lines[e.lineNumber - 1].substring(0, e.column - 1) + n[0] + this._lines[e.lineNumber - 1].substring(e.column - 1));
				return;
			}
			n[n.length - 1] += this._lines[e.lineNumber - 1].substring(e.column - 1), this._setLineText(e.lineNumber - 1, this._lines[e.lineNumber - 1].substring(0, e.column - 1) + n[0]);
			const r = new Uint32Array(n.length - 1);
			for (let s = 1; s < n.length; s++) this._lines.splice(e.lineNumber + s - 1, 0, n[s]), r[s - 1] = n[s].length + this._eol.length;
			this._lineStarts && this._lineStarts.insertValues(e.lineNumber, r);
		}
	}, bu = class {
		constructor() {
			this._models = Object.create(null);
		}
		getModel(e) {
			return this._models[e];
		}
		getModels() {
			const e = [];
			return Object.keys(this._models).forEach((t) => e.push(this._models[t])), e;
		}
		$acceptNewModel(e) {
			this._models[e.url] = new vu(Zn.parse(e.url), e.lines, e.EOL, e.versionId);
		}
		$acceptModelChanged(e, t) {
			this._models[e] && this._models[e].onEvents(t);
		}
		$acceptRemovedModel(e) {
			this._models[e] && delete this._models[e];
		}
	}, vu = class extends wu {
		get uri() {
			return this._uri;
		}
		get eol() {
			return this._eol;
		}
		getValue() {
			return this.getText();
		}
		findMatches(e) {
			const t = [];
			for (let n = 0; n < this._lines.length; n++) {
				const r = this._lines[n], s = this.offsetAt(new z(n + 1, 1)), i = r.matchAll(e);
				for (const o of i) (o.index || o.index === 0) && (o.index = o.index + s), t.push(o);
			}
			return t;
		}
		getLinesContent() {
			return this._lines.slice(0);
		}
		getLineCount() {
			return this._lines.length;
		}
		getLineContent(e) {
			return this._lines[e - 1];
		}
		getWordAtPosition(e, t) {
			const n = ar(e.column, Zi(t), this._lines[e.lineNumber - 1], 0);
			return n ? new B(e.lineNumber, n.startColumn, e.lineNumber, n.endColumn) : null;
		}
		words(e) {
			const t = this._lines, n = this._wordenize.bind(this);
			let r = 0, s = "", i = 0, o = [];
			return { *[Symbol.iterator]() {
				for (;;) if (i < o.length) {
					const l = s.substring(o[i].start, o[i].end);
					i += 1, yield l;
				} else if (r < t.length) s = t[r], o = n(s, e), i = 0, r += 1;
				else break;
			} };
		}
		getLineWords(e, t) {
			const n = this._lines[e - 1], r = this._wordenize(n, t), s = [];
			for (const i of r) s.push({
				word: n.substring(i.start, i.end),
				startColumn: i.start + 1,
				endColumn: i.end + 1
			});
			return s;
		}
		_wordenize(e, t) {
			const n = [];
			let r;
			for (t.lastIndex = 0; (r = t.exec(e)) && r[0].length !== 0;) n.push({
				start: r.index,
				end: r.index + r[0].length
			});
			return n;
		}
		getValueInRange(e) {
			if (e = this._validateRange(e), e.startLineNumber === e.endLineNumber) return this._lines[e.startLineNumber - 1].substring(e.startColumn - 1, e.endColumn - 1);
			const t = this._eol, n = e.startLineNumber - 1, r = e.endLineNumber - 1, s = [];
			s.push(this._lines[n].substring(e.startColumn - 1));
			for (let i = n + 1; i < r; i++) s.push(this._lines[i]);
			return s.push(this._lines[r].substring(0, e.endColumn - 1)), s.join(t);
		}
		offsetAt(e) {
			return e = this._validatePosition(e), this._ensureLineStarts(), this._lineStarts.getPrefixSum(e.lineNumber - 2) + (e.column - 1);
		}
		positionAt(e) {
			e = Math.floor(e), e = Math.max(0, e), this._ensureLineStarts();
			const t = this._lineStarts.getIndexOf(e), n = this._lines[t.index].length;
			return {
				lineNumber: 1 + t.index,
				column: 1 + Math.min(t.remainder, n)
			};
		}
		_validateRange(e) {
			const t = this._validatePosition({
				lineNumber: e.startLineNumber,
				column: e.startColumn
			}), n = this._validatePosition({
				lineNumber: e.endLineNumber,
				column: e.endColumn
			});
			return t.lineNumber !== e.startLineNumber || t.column !== e.startColumn || n.lineNumber !== e.endLineNumber || n.column !== e.endColumn ? {
				startLineNumber: t.lineNumber,
				startColumn: t.column,
				endLineNumber: n.lineNumber,
				endColumn: n.column
			} : e;
		}
		_validatePosition(e) {
			if (!z.isIPosition(e)) throw new Error("bad position");
			let { lineNumber: t, column: n } = e, r = !1;
			if (t < 1) t = 1, n = 1, r = !0;
			else if (t > this._lines.length) t = this._lines.length, n = this._lines[t - 1].length + 1, r = !0;
			else {
				const s = this._lines[t - 1].length + 1;
				n < 1 ? (n = 1, r = !0) : n > s && (n = s, r = !0);
			}
			return r ? {
				lineNumber: t,
				column: n
			} : e;
		}
	}, Dr, oa = class En {
		constructor(t = null) {
			this._foreignModule = t, this._requestHandlerBrand = void 0, this._workerTextModelSyncServer = new bu();
		}
		dispose() {}
		async $ping() {
			return "pong";
		}
		_getModel(t) {
			return this._workerTextModelSyncServer.getModel(t);
		}
		getModels() {
			return this._workerTextModelSyncServer.getModels();
		}
		$acceptNewModel(t) {
			this._workerTextModelSyncServer.$acceptNewModel(t);
		}
		$acceptModelChanged(t, n) {
			this._workerTextModelSyncServer.$acceptModelChanged(t, n);
		}
		$acceptRemovedModel(t) {
			this._workerTextModelSyncServer.$acceptRemovedModel(t);
		}
		async $computeUnicodeHighlights(t, n, r) {
			const s = this._getModel(t);
			return s ? xl.computeUnicodeHighlights(s, n, r) : {
				ranges: [],
				hasMore: !1,
				ambiguousCharacterCount: 0,
				invisibleCharacterCount: 0,
				nonBasicAsciiCharacterCount: 0
			};
		}
		async $findSectionHeaders(t, n) {
			const r = this._getModel(t);
			return r ? au(r, n) : [];
		}
		async $computeDiff(t, n, r, s, i = !1) {
			const o = this._getModel(t), l = this._getModel(n);
			if (!o || !l) return null;
			const u = (await eu(s, (c) => this._resolveLinesDiffComputer(c)))(o.getLinesContent(), l.getLinesContent(), r, i);
			return En.toDiffComputationResult(o, l, u);
		}
		_resolveLinesDiffComputer(t) {
			return yu(t);
		}
		static toDiffComputationResult(t, n, r) {
			const { result: s, validity: i, fallback: o } = r, l = s.changes.length > 0 ? !1 : this._modelsAreIdentical(t, n);
			function u(c) {
				return c.map((h) => [
					h.original.startLineNumber,
					h.original.endLineNumberExclusive,
					h.modified.startLineNumber,
					h.modified.endLineNumberExclusive,
					h.innerChanges?.map((m) => [
						m.originalRange.startLineNumber,
						m.originalRange.startColumn,
						m.originalRange.endLineNumber,
						m.originalRange.endColumn,
						m.modifiedRange.startLineNumber,
						m.modifiedRange.startColumn,
						m.modifiedRange.endLineNumber,
						m.modifiedRange.endColumn
					])
				]);
			}
			return {
				identical: l,
				quitEarly: s.hitTimeout,
				validity: i,
				fallback: o,
				changes: u(s.changes),
				moves: s.moves.map((c) => [
					c.lineRangeMapping.original.startLineNumber,
					c.lineRangeMapping.original.endLineNumberExclusive,
					c.lineRangeMapping.modified.startLineNumber,
					c.lineRangeMapping.modified.endLineNumberExclusive,
					u(c.changes)
				])
			};
		}
		static _modelsAreIdentical(t, n) {
			const r = t.getLineCount();
			if (r !== n.getLineCount()) return !1;
			for (let s = 1; s <= r; s++) if (t.getLineContent(s) !== n.getLineContent(s)) return !1;
			return !0;
		}
		async $computeMoreMinimalEdits(t, n, r) {
			const s = this._getModel(t);
			if (!s) return n;
			const i = [];
			let o;
			n = n.slice(0).sort((u, c) => u.range && c.range ? B.compareRangesUsingStarts(u.range, c.range) : (u.range ? 0 : 1) - (c.range ? 0 : 1));
			let l = 0;
			for (let u = 1; u < n.length; u++) B.getEndPosition(n[l].range).equals(B.getStartPosition(n[u].range)) ? (n[l].range = B.fromPositions(B.getStartPosition(n[l].range), B.getEndPosition(n[u].range)), n[l].text += n[u].text) : (l++, n[l] = n[u]);
			n.length = l + 1;
			for (let { range: u, text: c, eol: h } of n) {
				if (typeof h == "number" && (o = h), B.isEmpty(u) && !c) continue;
				const m = s.getValueInRange(u);
				if (c = c.replace(/\r\n|\n|\r/g, s.eol), m === c) continue;
				if (Math.max(c.length, m.length) > En._diffLimit) {
					i.push({
						range: u,
						text: c
					});
					continue;
				}
				const g = Mo(m, c, r), f = s.offsetAt(B.lift(u).getStartPosition()), d = [];
				let p = !1;
				for (const y of g) {
					const v = y.originalStart + y.originalLength, L = s.positionAt(f + y.originalStart), b = s.positionAt(f + v), x = s.getLineContent(L.lineNumber), N = s.getLineContent(b.lineNumber), R = L.column > 1 && xe(x.charCodeAt(L.column - 2)), _ = b.column > 1 && b.column <= N.length && xe(N.charCodeAt(b.column - 2));
					if (R || _) {
						p = !0;
						break;
					}
					const S = {
						text: c.slice(y.modifiedStart, y.modifiedStart + y.modifiedLength),
						range: {
							startLineNumber: L.lineNumber,
							startColumn: L.column,
							endLineNumber: b.lineNumber,
							endColumn: b.column
						}
					};
					s.getValueInRange(S.range) !== S.text && d.push(S);
				}
				p ? i.push({
					range: u,
					text: c
				}) : i.push(...d);
			}
			return typeof o == "number" && i.push({
				eol: o,
				text: "",
				range: {
					startLineNumber: 0,
					startColumn: 0,
					endLineNumber: 0,
					endColumn: 0
				}
			}), i;
		}
		async $computeLinks(t) {
			const n = this._getModel(t);
			return n ? qo(n) : null;
		}
		async $computeDefaultDocumentColors(t) {
			const n = this._getModel(t);
			return n ? ru(n) : null;
		}
		async $textualSuggest(t, n, r, s) {
			const i = new es(), o = new RegExp(r, s), l = /* @__PURE__ */ new Set();
			e: for (const u of t) {
				const c = this._getModel(u);
				if (c) {
					for (const h of c.words(o)) if (!(h === n || !isNaN(Number(h))) && (l.add(h), l.size > En._suggestionsLimit)) break e;
				}
			}
			return {
				words: Array.from(l),
				duration: i.elapsed()
			};
		}
		async $computeWordRanges(t, n, r, s) {
			const i = this._getModel(t);
			if (!i) return Object.create(null);
			const o = new RegExp(r, s), l = Object.create(null);
			for (let u = n.startLineNumber; u < n.endLineNumber; u++) {
				const c = i.getLineWords(u, o);
				for (const h of c) {
					if (!isNaN(Number(h.word))) continue;
					let m = l[h.word];
					m || (m = [], l[h.word] = m), m.push({
						startLineNumber: u,
						startColumn: h.startColumn,
						endLineNumber: u,
						endColumn: h.endColumn
					});
				}
			}
			return l;
		}
		async $navigateValueSet(t, n, r, s, i) {
			const o = this._getModel(t);
			if (!o) return null;
			const l = new RegExp(s, i);
			n.startColumn === n.endColumn && (n = {
				startLineNumber: n.startLineNumber,
				startColumn: n.startColumn,
				endLineNumber: n.endLineNumber,
				endColumn: n.endColumn + 1
			});
			const u = o.getValueInRange(n), c = o.getWordAtPosition({
				lineNumber: n.startLineNumber,
				column: n.startColumn
			}, l);
			if (!c) return null;
			const h = o.getValueInRange(c);
			return Ns.INSTANCE.navigateValueSet(n, u, c, h, r);
		}
		$fmr(t, n) {
			if (!this._foreignModule || typeof this._foreignModule[t] != "function") return Promise.reject(/* @__PURE__ */ new Error("Missing requestHandler or method: " + t));
			try {
				return Promise.resolve(this._foreignModule[t].apply(this._foreignModule, n));
			} catch (r) {
				return Promise.reject(r);
			}
		}
	};
	Dr = oa, Dr._diffLimit = 1e5, Dr._suggestionsLimit = 1e4, typeof importScripts == "function" && (globalThis.monaco = hl());
	function yu(e) {
		switch (e) {
			case "legacy": return Wt.getLegacy();
			case "advanced": return Wt.getDefault();
			case "advanced-external": return Wt.getAdvancedExternal();
			case "advanced-wasm": return Wt.getAdvancedWasm();
		}
	}
	var la, ua = class jr {
		static getChannel(t) {
			return t.getChannel(jr.CHANNEL_NAME);
		}
		static setChannel(t, n) {
			t.setChannel(jr.CHANNEL_NAME, n);
		}
	};
	la = ua, la.CHANNEL_NAME = "editorWorkerHost";
	function Lu(e) {
		let t;
		const n = So((r) => {
			const s = ua.getChannel(r);
			return t = e({
				host: new Proxy({}, { get(i, o, l) {
					if (o !== "then") {
						if (typeof o != "string") throw new Error("Not supported");
						return (...u) => s.$fhr(o, u);
					}
				} }),
				getMirrorModels: () => n.requestHandler.getModels()
			}), new oa(t);
		});
		return t;
	}
	let _u = !1;
	function Nu() {
		return _u;
	}
	self.onmessage = () => {
		Nu() || Lu(() => ({}));
	};
})();
