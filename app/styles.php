<style>
    * { box-sizing: border-box; }
    :root { color-scheme: light; font: 16px/1.5 system-ui, sans-serif; color: #222b2b; background: #f5f1e9; }
    body { margin: 0; }
    a { color: #775128; text-underline-offset: .2em; }
    a:focus-visible, input:focus-visible, button:focus-visible, select:focus-visible, textarea:focus-visible { outline: 3px solid #a2582e; outline-offset: 3px; }
    .frame { width: min(100% - 2rem, 72rem); margin: 0 auto; }
    .bar { background: #fffaf2; border-bottom: 1px solid #d8d0c3; }
    .bar-inner { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: .65rem; min-height: 4.2rem; padding-block: .45rem; }
    .brand { display: inline-flex; align-items: center; gap: .55rem; color: #253535; text-decoration: none; font-weight: 750; }
    .brand-mark { display: grid; place-items: center; width: 2rem; height: 2rem; border-radius: .43rem; color: #fff8ed; background: #304744; font-family: Georgia, serif; }
    .main { padding: clamp(1.3rem, 3.6vw, 3rem) 0; }
    .signin { display: grid; grid-template-columns: 1fr 1fr; border-radius: 1rem; overflow: hidden; box-shadow: 0 14px 42px #2f33231a; }
    .intro { padding: clamp(1.6rem, 5vw, 4.15rem); align-content: center; background: #283e3c; color: #fff8ea; }
    .intro h1 { max-width: 13ch; font-size: clamp(2.7rem, 6vw, 5.5rem); }
    .intro p { max-width: 38ch; color: #e2e7d8; font-size: 1.1rem; }
    h1, h2 { font-family: Georgia, serif; line-height: 1.08; font-weight: 500; letter-spacing: -.04em; margin: 0 0 .85rem; overflow-wrap: anywhere; }
    h1 { font-size: clamp(2.5rem, 5vw, 4.35rem); }
    h2 { font-size: clamp(1.65rem, 3vw, 2.15rem); }
    h3 { margin: 0 0 .4rem; line-height: 1.2; overflow-wrap: anywhere; }
    p { margin: .35rem 0 .85rem; }
    .muted { color: #535e53; }
    .panel { background: #fffdf7; border: 1px solid #dcd4c6; border-radius: .8rem; padding: clamp(1rem, 2.7vw, 1.75rem); min-width: 0; }
    .auth-panel { padding: clamp(1.4rem, 4vw, 3rem); border: 0; border-radius: 0; }
    .auth-panel > p:last-child { margin: 1.1rem 0 0; }
    .intro, .panel { min-width: 0; }
    label { display: grid; gap: .25rem; font-weight: 650; font-size: .94rem; }
    input, select, textarea, button { font: inherit; }
    input, select, textarea { width: 100%; min-width: 0; padding: .6rem .68rem; color: #202b2a; background: #fff; border: 1px solid #908e80; border-radius: .45rem; }
    textarea { font-family: ui-monospace, monospace; }
    button, .secondary { display: inline-block; border: 1px solid transparent; border-radius: .43rem; padding: .6rem .85rem; font-weight: 700; cursor: pointer; text-decoration: none; }
    button { background: #304744; color: #fffaf2; }
    button:hover { background: #1d3331; }
    button:disabled { background: #e8e5db; color: #535b52; cursor: default; }
    .secondary { color: #344744; background: #fffaf2; border-color: #b7b5a9; }
    .secondary:hover { background: #eee9df; }
    .stack, .section-stack { display: grid; gap: .9rem; }
    .section-stack { gap: 1.3rem; margin-top: 1.25rem; }
    .grid-two { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.1rem; }
    .metrics { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: .8rem; margin: 1.25rem 0; }
    .metric { padding: .8rem 1rem; border: 1px solid #d3c7b6; border-radius: .5rem; background: #ebe4d4; }
    .metric strong { display: block; font-size: 1.55rem; color: #263a37; }
    .customer-grid { display: grid; grid-template-columns: minmax(0, .8fr) minmax(0, 1.2fr); gap: 1.1rem; }
    .wallet { color: #fbf5e6; background: #283e3c; border-color: #283e3c; }
    .wallet strong { display: block; font-family: Georgia, serif; font-size: clamp(2.8rem, 5vw, 4.5rem); line-height: 1; padding: .45rem 0; }
    .wallet p { margin: 0; color: #d8e3d6; }
    .message { margin: 0 0 .9rem; padding: .7rem .85rem; border: 1px solid; border-radius: .45rem; }
    .error { color: #803b26; background: #faeae1; border-color: #d9a393; }
    .success { color: #294f42; background: #e5efe2; border-color: #a7c1ae; }
    .entries { list-style: none; margin: 0; padding: 0; }
    .entries li { padding: .72rem 0; border-top: 1px solid #e1d9ca; overflow-wrap: anywhere; }
    .row { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: .5rem; }
    .reward-edit { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); align-items: end; gap: .65rem; margin-top: .65rem; }
    .reward-edit button { justify-self: start; }
    :target { scroll-margin-top: 1rem; }
    .pagenav { display: flex; flex-wrap: wrap; gap: .45rem 1rem; margin: .85rem 0; }
    .table-wrap { overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; text-align: left; font-size: .91rem; }
    th, td { padding: .55rem .5rem; border-bottom: 1px solid #e1d9ca; }
    th { color: #49584e; }
    .compact { font-size: .9rem; padding: .35rem .55rem; }
    .receipt { background: #e8f0e5; }
    @media (max-width: 46rem) {
        .signin, .customer-grid, .grid-two { grid-template-columns: 1fr; }
        .metrics { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 24rem) { .reward-edit { grid-template-columns: 1fr; } }
</style>
