<style>
    :root {
        color-scheme: light;
        font: 16px/1.5 "Segoe UI", system-ui, sans-serif;
        color: #151c35;
        background: #f3f6fb;
        --ink: #151c35;
        --muted: #515d76;
        --accent: #384de5;
        --accent-deep: #2d3bb7;
        --border: #dbe2ef;
        --surface: #fff;
        --radius: 1rem;
    }
    * { box-sizing: border-box; }
    body { margin: 0; }
    a { color: var(--accent-deep); text-underline-offset: .2em; }
    :focus-visible { outline: 3px solid #5553ec; outline-offset: 3px; }
    h1, h2, h3 { color: inherit; overflow-wrap: anywhere; }
    h1, h2 { margin: 0 0 .7rem; line-height: 1.1; letter-spacing: -.038em; }
    h1 { font-size: clamp(2rem, 4.3vw, 3.25rem); font-weight: 780; }
    h2 { font-size: clamp(1.25rem, 2vw, 1.7rem); font-weight: 740; }
    h3 { margin: 0 0 .25rem; font-size: 1.02rem; line-height: 1.25; }
    p { margin: .3rem 0 .85rem; }
    .muted { color: var(--muted); }
    .frame { width: min(calc(100% - 2rem), 76rem); margin-inline: auto; }
    .customer-page .main { max-width: 68rem; }
    .bar { background: var(--surface); border-bottom: 1px solid var(--border); }
    .bar-inner { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: .55rem; min-height: 4.4rem; padding-block: .45rem; }
    .brand { display: inline-flex; align-items: center; gap: .65rem; color: var(--ink); text-decoration: none; font-size: 1.08rem; font-weight: 780; letter-spacing: -.025em; }
    .brand-mark { position: relative; display: grid; place-items: center; width: 2.15rem; height: 2.15rem; border-radius: .65rem; background: var(--accent); }
    .brand-mark::before { content: ""; width: .9rem; height: .9rem; border: 2px solid #fff; border-radius: .18rem; transform: rotate(-12deg); }
    .brand-mark::after { content: ""; position: absolute; top: .67rem; width: .34rem; height: .23rem; border-radius: 1px; background: #fff; transform: translateX(-.09rem) rotate(-12deg); }
    .main { padding-block: clamp(1.35rem, 4vw, 3.15rem); }
    .page-heading { margin-bottom: clamp(1.1rem, 2.5vw, 1.85rem); }
    .page-heading h1 { margin-bottom: .32rem; }
    .page-heading p { margin: 0; }
    .panel {
        min-width: 0;
        padding: clamp(1.05rem, 2.8vw, 1.75rem);
        border: 1px solid var(--border);
        border-radius: var(--radius);
        background: var(--surface);
        box-shadow: 0 3px 12px #222e6208;
    }
    .signin {
        display: grid;
        grid-template-columns: minmax(0, 1.12fr) minmax(0, .88fr);
        min-height: clamp(34rem, 73vh, 44rem);
        max-width: 70rem;
        margin-inline: auto;
        overflow: hidden;
        border: 1px solid var(--border);
        border-radius: 1.4rem;
        box-shadow: 0 22px 58px #20265017;
    }
    .intro { position: relative; isolation: isolate; min-width: 0; background: #110b38; color: #fff; }
    .signin-art, .intro::after { position: absolute; inset: 0; width: 100%; height: 100%; }
    .signin-art { z-index: -2; object-fit: cover; object-position: center 58%; }
    .intro::after { content: ""; z-index: -1; background: linear-gradient(180deg, #10092ccc 0%, #10092c70 38%, transparent 68%); }
    .intro-copy { padding: clamp(1.65rem, 4.8vw, 3.65rem); }
    .intro h1 { max-width: 13ch; font-size: clamp(2.55rem, 5vw, 4.4rem); letter-spacing: -.055em; }
    .intro p { max-width: 39ch; color: #e5e4ff; font-size: clamp(.99rem, 1.5vw, 1.12rem); }
    .auth-panel { display: grid; align-content: center; padding: clamp(1.6rem, 4.5vw, 4rem); border: 0; border-radius: 0; }
    .auth-panel h2 { margin-bottom: 1.28rem; font-size: clamp(1.6rem, 3vw, 2.15rem); }
    .auth-panel > p:last-child { margin: 1.15rem 0 0; }
    label { display: grid; gap: .35rem; min-width: 0; font-weight: 650; font-size: .92rem; }
    input, select, textarea, button { font: inherit; }
    input, select, textarea {
        width: 100%;
        min-width: 0;
        min-height: 2.75rem;
        padding: .6rem .72rem;
        color: var(--ink);
        background: #fbfcff;
        border: 1px solid #aebad1;
        border-radius: .63rem;
    }
    input::placeholder { color: #646f87; }
    textarea, .code-text, input[name="box_code"] { font-family: ui-monospace, "Cascadia Code", Consolas, monospace; }
    button, .secondary {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 2.72rem;
        border: 1px solid transparent;
        border-radius: .62rem;
        padding: .58rem .92rem;
        font-weight: 700;
        cursor: pointer;
        text-decoration: none;
    }
    button { background: var(--accent); color: #fff; }
    button:hover { background: var(--accent-deep); }
    button:disabled { background: #e8ecf5; color: #505e77; cursor: default; }
    .secondary { color: #344364; background: #fff; border-color: #c6cfe0; }
    .secondary:hover { color: var(--accent-deep); background: #eef1ff; }
    .stack, .section-stack { display: grid; gap: .95rem; }
    .section-stack { gap: 1.15rem; margin-top: 1.2rem; }
    .grid-two { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.15rem; }
    .customer-grid { display: grid; grid-template-columns: minmax(0, .9fr) minmax(0, 1.1fr); gap: 1.15rem; }
    .wallet {
        position: relative;
        overflow: hidden;
        isolation: isolate;
        min-height: 12.75rem;
        color: #fff;
        border-color: #303da3;
        background: linear-gradient(121deg, #161d5e, #3248d4 90%);
    }
    .wallet::after { content: ""; position: absolute; z-index: -1; inset: 0; background: repeating-radial-gradient(circle at 103% 101%, #eef0ff21 0 1px, transparent 1px 23px); }
    .wallet h2 { color: #e1e7ff; font-size: 1rem; font-weight: 670; letter-spacing: 0; }
    .wallet strong { display: block; font-size: clamp(3.3rem, 7vw, 5.2rem); line-height: 1.05; font-weight: 780; font-variant-numeric: tabular-nums; }
    .wallet p { margin: .35rem 0 0; color: #e6ebff; }
    .owner-layout { display: grid; grid-template-columns: 12.8rem minmax(0, 1fr); gap: clamp(1.1rem, 3vw, 2.2rem); align-items: start; }
    .dashboard-rail { position: sticky; top: 1.25rem; padding: .6rem; border: 1px solid var(--border); border-radius: var(--radius); background: var(--surface); }
    .dashboard-nav { display: grid; gap: .22rem; }
    .dashboard-nav a { display: block; padding: .63rem .75rem; border-radius: .54rem; color: #354262; font-size: .91rem; font-weight: 650; text-decoration: none; }
    .dashboard-nav a:hover { background: #f0f3fd; color: var(--accent-deep); }
    .owner-layout:not(:has(:target)) .dashboard-nav a[href="#overview"],
    .owner-layout:has(#overview:target) .dashboard-nav a[href="#overview"],
    .owner-layout:has(#issue:target) .dashboard-nav a[href="#issue"],
    .owner-layout:has(#rewards:target) .dashboard-nav a[href="#rewards"],
    .owner-layout:has(#redemptions:target) .dashboard-nav a[href="#redemptions"],
    .owner-layout:has(#boxes:target) .dashboard-nav a[href="#boxes"] { background: #ebefff; color: var(--accent-deep); }
    .dashboard-content { min-width: 0; }
    .dashboard-unavailable { grid-column: 1 / -1; }
    .metrics { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: .85rem; margin: 1.15rem 0; }
    .metric {
        min-width: 0;
        padding: .92rem 1rem;
        border: 1px solid var(--border);
        border-radius: .75rem;
        background: var(--surface);
        color: var(--muted);
        font-size: .88rem;
        font-weight: 630;
        overflow-wrap: anywhere;
    }
    .metric strong { display: block; color: var(--accent-deep); font-size: clamp(1.65rem, 3vw, 2.3rem); font-weight: 780; line-height: 1.13; margin-bottom: .28rem; font-variant-numeric: tabular-nums; }
    .message { margin: 0 0 .95rem; padding: .73rem .9rem; border: 1px solid; border-radius: .65rem; }
    .error { color: #8c282e; background: #fff0f2; border-color: #e9b6be; }
    .success { color: #17583e; background: #ecfbf2; border-color: #acd8bf; }
    .entries { list-style: none; margin: 0; padding: 0; }
    .entries li { padding: .8rem 0; border-top: 1px solid var(--border); overflow-wrap: anywhere; }
    .row { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: .6rem; }
    .point-delta { font-weight: 700; }
    .earned { color: #176846; }
    .spent { color: #5b4c88; }
    .status { display: inline-block; padding: .15rem .52rem; border-radius: 999px; font-size: .8rem; line-height: 1.5; font-weight: 680; white-space: nowrap; }
    .status-pending { background: #fff2d6; color: #704a0e; }
    .status-complete { background: #ddf6e9; color: #165540; }
    .status-unused { background: #e8edff; color: #354594; }
    .status-void { background: #ffe8ed; color: #8b283e; }
    .reward-edit { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); align-items: end; gap: .6rem; margin-top: .7rem; }
    .reward-edit button { justify-self: start; }
    :target { scroll-margin-top: 1.2rem; }
    .pagenav { display: flex; flex-wrap: wrap; gap: .45rem 1rem; margin: .7rem 0; }
    .table-wrap { overflow-x: auto; }
    .table-wrap .code-text { overflow-wrap: anywhere; }
    .code-unavailable { display: block; }
    .code-pages { margin-top: .85rem; }
    .restore-boxes { margin-block: .9rem; padding: .72rem .85rem; border: 1px solid var(--border); border-radius: .65rem; }
    .restore-boxes summary { cursor: pointer; font-weight: 650; }
    .restore-boxes form { margin-top: .6rem; }
    .restore-boxes p { margin: 0; }
    table { width: 100%; border-collapse: collapse; text-align: left; font-size: .91rem; }
    th, td { padding: .6rem .58rem; border-bottom: 1px solid var(--border); }
    th { background: #f6f8fe; color: #42506c; white-space: nowrap; }
    .compact { min-height: 2.25rem; font-size: .88rem; padding: .35rem .65rem; }
    .receipt { background: #ecf0ff; border-color: #c8d2ff; }
    .stock-alert { color: #704a0e; background: #fff6e0; border-color: #edcf91; }
    .metric-over strong { color: #8c282e; }
    .directory-layout { display: grid; grid-template-columns: minmax(15rem, 1fr) minmax(0, 2fr); gap: 1.15rem; align-items: start; }
    .detail-stack { margin-top: 0; }
    .report-filters { display: flex; flex-wrap: wrap; align-items: end; gap: .65rem; margin-bottom: .9rem; }
    #performance .grid-two { margin: 1rem 0 1.3rem; }
    .label-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(11rem, 1fr)); gap: .75rem; }
    .box-label {
        break-inside: avoid;
        display: grid;
        justify-items: center;
        gap: .24rem;
        padding: .65rem;
        border: 1px solid var(--border);
        border-radius: .5rem;
        background: #fff;
        text-align: center;
        overflow-wrap: anywhere;
    }
    @media print {
        :root { color: #000; background: #fff; }
        .bar, .no-print { display: none; }
        .frame { width: 100%; padding: 0; }
        .box-label { border: 1px solid #555; border-radius: 0; }
    }
    @media (max-width: 60rem) {
        .owner-layout { grid-template-columns: 1fr; }
        .dashboard-rail { position: static; margin-bottom: .12rem; }
        .dashboard-nav { display: flex; flex-wrap: wrap; }
    }
    @media (max-width: 46rem) {
        .signin, .customer-grid, .grid-two, .directory-layout { grid-template-columns: 1fr; }
        .intro { min-height: 15.8rem; }
        .intro h1 { max-width: 17ch; }
        .signin-art { object-position: center 64%; }
        .intro::after { background: linear-gradient(90deg, #0d082ecf 0%, #0d082ea6 58%, #0d082e2d 100%); }
        .intro p { max-width: 31ch; }
        .metrics { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .wallet { min-height: 11rem; }
    }
    @media (max-width: 27rem) {
        .frame { width: calc(100% - 1.4rem); }
        .dashboard-nav a { padding: .48rem .52rem; }
        .reward-edit { grid-template-columns: 1fr 1fr; }
        .table-wrap th, .table-wrap td { padding: .45rem .3rem; font-size: .8rem; overflow-wrap: anywhere; }
        .table-wrap th { white-space: normal; }
        .table-wrap .compact { min-height: 2rem; padding: .22rem .38rem; font-size: .78rem; }
    }
</style>
