import {
    a2 as D,
    b as R,
    i as m,
    d as X,
    V as x,
    _ as j,
    N as k,
    F as l,
    H as _,
    Q as r,
    O as s,
    ae as i,
    aw as C,
    R as d,
    af as z,
    ag as E,
    ad as F,
    ai as P,
    a4 as H
} from "./index-C5pt7ueH.js?v=real-sync-v8-moto-css";
import {
    u as K,
    h as O
} from "./main.vue_vue_type_style_index_0_scoped_d3b4a951_lang-Dnzs9hqV.js?v=real-sync-v8-moto-css";
import {
    u as A
} from "./index-C24FgC9F.js?v=real-sync-v8-moto-css";
import {
    E as G
} from "./index-BuN1ll_W.js?v=real-sync-v8-moto-css";
import "./index-OkfEt5M6.js?v=real-sync-v8-moto-css";
import "./___vite-browser-external_commonjs-proxy-C43wNSla.js?v=real-sync-v8-moto-css";
import "./BetRule-oMEUe2Jx.js?v=real-sync-v8-moto-css";
import "./Winning-BWcAt6aX.js?v=real-sync-v8-moto-css";
import "./index-b1DWFBPL.js?v=real-sync-v8-moto-css";
import "./enum-LPU0bljN.js?v=real-sync-v8-moto-css";
import "./number-yrxLPix2.js?v=real-sync-v8-moto-css";
import "./k3-YUa75qQj.js?v=real-sync-v8-moto-css";
import "./audio-DYgRisLA.js?v=real-sync-v8-moto-css";
import "./ChangLong-BP4xHA-K.js?v=real-sync-v8-moto-css";
const Q = D({
        __name: "Trend",
        setup(p, {
            expose: w
        }) {
            w();
            const {
                gameCode: h
            } = K(), {
                t: a
            } = R(), {
                historyIssues: v,
                historyIssuesTotalPage: u
            } = A(), t = m([]), c = m(!1), f = X(() => t.value.length ? t.value : v.value), n = m(u.value), g = m(10), o = m(1), b = () => {
                o.value < 2 || (o.value--, N())
            }, I = () => {
                o.value++, !(o.value > n.value) && N()
            }, N = async () => {
                try {
                    c.value = !0;
                    const {
                        result: T,
                        data: e
                    } = await O({
                        gameCode: h.value,
                        pageNo: o.value,
                        pageSize: g.value
                    });
                    T && (t.value = e.list || [], o.value = e.pageNo || 1, n.value = e.totalPage || 0)
                } catch {} finally {
                    c.value = !1
                }
            };
            x(v, () => {
                t.value = [], o.value = 1
            }), x(u, () => {
                n.value = u.value
            });

            function S(T) {
                const e = `${T}`.split("").map(Number);
                if (e[0] === e[1] && e[1] === e[2]) return a("trendTXT4");
                if (e[0] === e[1] && e[1] !== e[2] || e[1] === e[2] && e[0] !== e[1] || e[0] === e[2] && e[0] !== e[1]) return a("trendTXT3");
                const y = [...e].sort((V, B) => V - B);
                return y[1] === y[0] + 1 && y[2] === y[1] + 1 ? a("betPopDesc7") : a("trendTXT1")
            }
            const L = {
                gameCode: h,
                t: a,
                historyIssues: v,
                historyIssuesTotalPage: u,
                NoaverageEmerdList: t,
                loading: c,
                emerdList: f,
                totalPage: n,
                pageSize: g,
                pageNo: o,
                pPage: b,
                nPage: I,
                getData: N,
                checkNumberType: S,
                Empty: G
            };
            return Object.defineProperty(L, "__isScriptSetup", {
                enumerable: !1,
                value: !0
            }), L
        }
    }),
    q = {
        class: "Trend__C"
    },
    J = {
        class: "Trend__C-head"
    },
    M = {
        class: "Trend__C-body"
    },
    U = {
        class: "Trend__C-body-premium"
    },
    W = {
        class: "Trend__C-body-gameText"
    },
    Y = {
        key: 1,
        class: "Trend__C-body-empty"
    },
    Z = {
        key: 0,
        class: "Trend__C-foot"
    },
    $ = {
        class: "Trend__C-foot-page"
    };

function ee(p, w, h, a, v, u) {
    const t = k("van-col"),
        c = k("van-row"),
        f = k("van-icon");
    return l(), _("div", q, [r("div", J, [s(c, null, {
        default: i(() => [s(t, {
            span: "9"
        }, {
            default: i(() => [C(d(p.$t("trendNumber")), 1)]),
            _: 1
        }), s(t, {
            span: "5"
        }, {
            default: i(() => [C(d(p.$t("trendResult")), 1)]),
            _: 1
        }), s(t, {
            span: "10"
        }, {
            default: i(() => [C(d(p.$t("trendNum")), 1)]),
            _: 1
        })]),
        _: 1
    })]), r("div", M, [a.emerdList.length ? (l(!0), _(z, {
        key: 0
    }, E(a.emerdList, (n, g) => (l(), F(c, {
        key: g
    }, {
        default: i(() => [s(t, {
            span: "10"
        }, {
            default: i(() => [C(d(n.issueNumber), 1)]),
            _: 2
        }, 1024), s(t, {
            span: "5"
        }, {
            default: i(() => [r("div", U, [(l(!0), _(z, null, E(n.premium, (o, b) => (l(), _("div", {
                key: b,
                class: P("number" + o)
            }, null, 2))), 128))])]),
            _: 2
        }, 1024), s(t, {
            span: "9"
        }, {
            default: i(() => [r("div", W, [r("span", null, d(a.checkNumberType(n.premium)), 1)])]),
            _: 2
        }, 1024)]),
        _: 2
    }, 1024))), 128)) : (l(), _("div", Y, [s(a.Empty)]))]), a.emerdList.length ? (l(), _("div", Z, [r("div", {
        class: P(["Trend__C-foot-previous", {
            disabled: a.pageNo <= 1
        }]),
        onClick: a.pPage
    }, [s(f, {
        name: "arrow-left",
        class: "Trend__C-icon",
        size: "20"
    })], 2), r("div", $, d(a.pageNo) + "/" + d(a.totalPage), 1), r("div", {
        class: P(["Trend__C-foot-next", {
            disabled: a.pageNo >= a.totalPage
        }]),
        onClick: a.nPage
    }, [s(f, {
        name: "arrow",
        class: "Trend__C-icon",
        size: "20"
    })], 2)])) : H("v-if", !0)])
}
const ve = j(Q, [
    ["render", ee],
    ["__scopeId", "data-v-11e16b29"],
    ["__file", "/home/jenkins/agent/workspace/AR014-Pages-india-lottery7/src/saasLottery/game/K3/components/k33/Trend.vue"]
]);
export {
    ve as
    default
};