import {
    a2 as B,
    b as T,
    i as p,
    d as j,
    V as w,
    _ as x,
    N as b,
    F as m,
    H as _,
    Q as n,
    O as o,
    ae as t,
    aw as C,
    R as r,
    af as L,
    ag as E,
    ad as F,
    a4 as O,
    ai as k
} from "./index-C5pt7ueH.js?v=real-sync-v8-moto-css";
import {
    u as H,
    h as K
} from "./main.vue_vue_type_style_index_0_scoped_d3b4a951_lang-Dnzs9hqV.js?v=real-sync-v8-moto-css";
import {
    u as A
} from "./index-C24FgC9F.js?v=real-sync-v8-moto-css";
import {
    E as Q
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
const q = B({
        __name: "Record",
        setup(l, {
            expose: N
        }) {
            N();
            const {
                gameCode: R,
                trigger: e
            } = H(), {
                t: G
            } = T(), {
                historyIssues: v,
                historyIssuesTotalPage: a
            } = A(), i = p([]), d = p(!1), c = j(() => i.value.length ? i.value : v.value), u = p(a.value), g = p(10), s = p(1), z = () => {
                s.value < 2 || (s.value--, h())
            }, D = () => {
                s.value++, !(s.value > u.value) && h()
            }, h = async () => {
                try {
                    d.value = !0;
                    const {
                        result: f,
                        data: y
                    } = await K({
                        gameCode: R.value,
                        pageNo: s.value,
                        pageSize: g.value
                    });
                    f && (i.value = y.list || [], s.value = y.pageNo || 1, u.value = y.totalPage || 0)
                } catch {} finally {
                    d.value = !1
                }
            };

            function I(f) {
                return f.split("").map(Number).reduce((S, V) => S + V, 0)
            }
            w(v, () => {
                i.value = [], s.value = 1
            }), w(a, () => {
                u.value = a.value
            });
            const P = {
                gameCode: R,
                trigger: e,
                t: G,
                historyIssues: v,
                historyIssuesTotalPage: a,
                NoaverageEmerdList: i,
                loading: d,
                emerdList: c,
                totalPage: u,
                pageSize: g,
                pageNo: s,
                pPage: z,
                nPage: D,
                getData: h,
                sumOfDigits: I,
                Empty: Q
            };
            return Object.defineProperty(P, "__isScriptSetup", {
                enumerable: !1,
                value: !0
            }), P
        }
    }),
    J = {
        class: "GameRecord__C"
    },
    M = {
        class: "GameRecord__C-head"
    },
    U = {
        class: "GameRecord__C-body"
    },
    W = {
        class: "GameRecord__C-body-premium"
    },
    X = {
        key: 1,
        class: "GameRecord__C-body-empty"
    },
    Y = {
        key: 0,
        class: "GameRecord__C-foot"
    },
    Z = {
        class: "GameRecord__C-foot-page"
    };

function $(l, N, R, e, G, v) {
    const a = b("van-col"),
        i = b("van-row"),
        d = b("van-icon");
    return m(), _("div", J, [n("div", M, [o(i, null, {
        default: t(() => [o(a, {
            span: "10"
        }, {
            default: t(() => [C(r(l.$t("gameRecordNum")), 1)]),
            _: 1
        }), o(a, {
            span: "8"
        }, {
            default: t(() => [C(r(l.$t("gameRecordTotal")), 1)]),
            _: 1
        }), o(a, {
            span: "6"
        }, {
            default: t(() => [C(r(l.$t("gameRecordResult")), 1)]),
            _: 1
        })]),
        _: 1
    })]), n("div", U, [e.emerdList.length ? (m(!0), _(L, {
        key: 0
    }, E(e.emerdList, (c, u) => (m(), F(i, {
        key: u
    }, {
        default: t(() => [o(a, {
            span: "9"
        }, {
            default: t(() => [C(r(c.issueNumber), 1)]),
            _: 2
        }, 1024), o(a, {
            span: "2"
        }, {
            default: t(() => [n("span", null, r(c.sum), 1)]),
            _: 2
        }, 1024), o(a, {
            span: "4"
        }, {
            default: t(() => [n("span", null, r(c.sum > 10 ? l.$t("big") : l.$t("small")), 1)]),
            _: 2
        }, 1024), o(a, {
            span: "4"
        }, {
            default: t(() => [n("span", null, r(c.sum % 2 ? l.$t("k3Odd") : l.$t("k3Even")), 1)]),
            _: 2
        }, 1024), O(` <van-col span="6">
						<span>{{ item.sum }}</span>
						<span>{{ sumOfDigits(item.premium) > 10 ? t('common.big') : t('common.small') }}</span>
						<span>{{ sumOfDigits(item.premium) % 2 ? t('common.odd') : t('common.even') }}</span>
					</van-col> `), o(a, {
            span: "5"
        }, {
            default: t(() => [n("div", W, [(m(!0), _(L, null, E(c.premium, (g, s) => (m(), _("div", {
                key: s,
                class: k("number" + g)
            }, null, 2))), 128))])]),
            _: 2
        }, 1024)]),
        _: 2
    }, 1024))), 128)) : (m(), _("div", X, [o(e.Empty)]))]), e.emerdList.length ? (m(), _("div", Y, [n("div", {
        class: k(["GameRecord__C-foot-previous", {
            disabled: e.pageNo <= 1
        }]),
        onClick: e.pPage
    }, [o(d, {
        name: "arrow-left",
        class: "GameRecord__C-icon",
        size: "20"
    })], 2), n("div", Z, r(e.pageNo) + "/" + r(e.totalPage), 1), n("div", {
        class: k(["GameRecord__C-foot-next", {
            disabled: e.pageNo >= e.totalPage
        }]),
        onClick: e.nPage
    }, [o(d, {
        name: "arrow",
        class: "GameRecord__C-icon",
        size: "20"
    })], 2)])) : O("v-if", !0)])
}
const pe = x(q, [
    ["render", $],
    ["__scopeId", "data-v-ad665b84"],
    ["__file", "/home/jenkins/agent/workspace/AR014-Pages-india-lottery7/src/saasLottery/game/K3/components/k33/Record.vue"]
]);
export {
    pe as
    default
};