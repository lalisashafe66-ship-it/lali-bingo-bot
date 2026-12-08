<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
  <title>Smart Bingo — Play &amp; Win</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <script src="https://telegram.org/js/telegram-web-app.js"></script>
  <style>
    :root {
      --bg-deep: #0b2429;
      --bg-card: #12363d;
      --bg-card-soft: #194750;
      --accent-gold: #f5b700;
      --accent-gold-hover: #ffcc29;
      --accent-green: #22c55e;
      --text-main: #f8fafc;
      --text-muted: #9ec0c7;
      --line-border: rgba(255, 255, 255, 0.12);
    }

    *, *::before, *::after {
      box-sizing: border-box;
      -webkit-tap-highlight-color: transparent;
    }

    body {
      margin: 0;
      padding: 0 0 76px 0;
      background: radial-gradient(circle at top, #17434b 0%, var(--bg-deep) 70%);
      color: var(--text-main);
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
      min-height: 100vh;
    }

    .top-bar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 8px 12px;
      background: rgba(11, 36, 41, 0.94);
      backdrop-filter: blur(10px);
      position: sticky;
      top: 0;
      z-index: 40;
    }

    .top-stripe {
      height: 5px;
      background: repeating-linear-gradient(
        135deg,
        var(--accent-gold) 0px,
        var(--accent-gold) 9px,
        #1e606e 9px,
        #1e606e 18px
      );
    }

    .brand-pill {
      display: flex;
      align-items: center;
      gap: 7px;
      font-weight: 900;
      font-size: 0.96rem;
    }

    .brand-diamond {
      width: 11px;
      height: 11px;
      transform: rotate(45deg);
      background: var(--accent-gold);
      box-shadow: 0 0 10px rgba(245, 183, 0, 0.65);
    }

    .balance-box {
      text-align: right;
      cursor: pointer;
    }

    .balance-label {
      display: block;
      font-size: 0.62rem;
      color: var(--text-muted);
      line-height: 1.05;
    }

    .balance-pill {
      background: transparent;
      border: none;
      color: var(--accent-gold);
      font-weight: 900;
      font-size: 0.92rem;
      padding: 0;
      cursor: pointer;
    }

    .hud-stats-bar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 4px;
      background: #146358;
      border: 1px solid rgba(255, 255, 255, 0.14);
      border-radius: 12px;
      padding: 6px 8px;
      margin-bottom: 6px;
      flex-wrap: wrap;
    }

    .hud-stat {
      display: flex;
      flex-direction: column;
      align-items: center;
      min-width: 44px;
      line-height: 1.15;
    }

    .hud-stat-lbl {
      font-size: 0.62rem;
      color: #b7dfd9;
      font-weight: 600;
    }

    .hud-stat-val {
      font-size: 0.78rem;
      font-weight: 900;
      color: #ffffff;
    }

    .hud-hint-btn {
      background: #1ea886;
      color: #ffffff;
      border: 1px solid #6ee7b7;
      border-radius: 14px;
      padding: 4px 10px;
      font-size: 0.72rem;
      font-weight: 800;
      cursor: pointer;
    }

    .hud-hint-btn.is-off {
      background: #374151;
      border-color: #6b7280;
      color: #d1d5db;
    }

    .hud-calls-controls {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
      background: #105349;
      border: 1px solid rgba(255, 255, 255, 0.12);
      border-radius: 12px;
      padding: 6px 8px;
      margin-bottom: 8px;
    }

    .hud-recent-pills {
      display: flex;
      align-items: center;
      gap: 6px;
    }

    .hud-call-pill {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-width: 40px;
      height: 32px;
      padding: 0 9px;
      border-radius: 16px;
      background: #1d7d6e;
      color: #ffffff;
      font-weight: 900;
      font-size: 0.78rem;
    }

    .hud-call-pill.current {
      background: #f59e0b;
      color: #111827;
      min-width: 48px;
      height: 36px;
      border-radius: 18px;
      font-size: 0.88rem;
    }

    .hud-toggles {
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .hud-toggle-item {
      display: flex;
      align-items: center;
      gap: 4px;
      font-size: 0.72rem;
      font-weight: 800;
    }

    .hud-switch {
      position: relative;
      display: inline-block;
      width: 38px;
      height: 20px;
      margin: 0;
    }

    .hud-switch input {
      opacity: 0;
      width: 0;
      height: 0;
    }

    .hud-slider {
      position: absolute;
      cursor: pointer;
      inset: 0;
      background: #4b5563;
      border-radius: 20px;
      transition: 0.2s;
    }

    .hud-slider::before {
      content: "";
      position: absolute;
      width: 14px;
      height: 14px;
      left: 3px;
      bottom: 3px;
      background: #ffffff;
      border-radius: 50%;
      transition: 0.2s;
    }

    .hud-switch input:checked + .hud-slider {
      background: #f59e0b;
    }

    .hud-switch input:checked + .hud-slider::before {
      transform: translateX(18px);
    }

    .hud-bottom-bar {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 10px;
      margin: 8px 0 10px;
    }

    .hud-pill-btn {
      border: none;
      border-radius: 22px;
      padding: 9px 14px;
      font-size: 0.86rem;
      font-weight: 900;
      color: #ffffff;
      cursor: pointer;
    }

    .hud-pill-btn.refresh {
      background: #22c55e;
    }

    .hud-pill-btn.leave {
      background: #ef4444;
    }

    body.hints-off .bingo-cell.hint-ready {
      background: #e2e8f0;
      color: #0f172a;
      box-shadow: none;
    }

    .section-title {
      font-size: 1.22rem;
      font-weight: 900;
      margin: 8px 0 3px;
      line-height: 1.15;
    }

    .section-sub {
      color: var(--text-muted);
      font-size: 0.78rem;
      margin-bottom: 8px;
      line-height: 1.3;
    }

    .onboarding-strip {
      background: var(--bg-card);
      border: 1px solid rgba(245, 183, 0, 0.35);
      border-radius: 12px;
      padding: 7px 10px;
      margin-bottom: 8px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
      flex-wrap: wrap;
    }

    .onboarding-step-text {
      font-size: 0.74rem;
      color: var(--text-main);
      font-weight: 700;
      flex: 1;
      min-width: 150px;
    }

    .onboarding-btns {
      display: flex;
      gap: 6px;
    }

    .card-panel {
      background: var(--bg-card);
      border: 1px solid var(--line-border);
      border-radius: 14px;
      padding: 9px 10px;
      margin-bottom: 8px;
    }

    .table-card {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      background: var(--bg-card);
      border: 2px solid var(--line-border);
      border-radius: 13px;
      padding: 8px 12px;
      margin-bottom: 7px;
      cursor: pointer;
      transition: all 0.15s ease;
    }

    .table-card.selected {
      border-color: var(--accent-gold);
      background: rgba(245, 183, 0, 0.12);
    }

    .table-card input[type="radio"] { display: none; }

    .table-big-amt {
      font-size: 1.45rem;
      font-weight: 900;
      line-height: 1;
      min-width: 36px;
      text-align: center;
    }

    .table-meta-title {
      font-weight: 900;
      font-size: 0.86rem;
      color: #fff;
      line-height: 1.15;
    }

    .table-meta-sub {
      font-size: 0.7rem;
      color: var(--text-muted);
      margin-top: 1px;
      line-height: 1.2;
    }

    .radio-ring {
      width: 18px;
      height: 18px;
      border-radius: 50%;
      border: 2px solid var(--text-muted);
      display: flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
    }

    .table-card.selected .radio-ring { border-color: var(--accent-gold); }

    .table-card.selected .radio-ring::after {
      content: "";
      width: 9px;
      height: 9px;
      border-radius: 50%;
      background: var(--accent-gold);
    }

    .legend-row {
      display: flex;
      align-items: center;
      gap: 14px;
      font-size: 0.74rem;
      font-weight: 700;
      margin: 3px 0 6px;
    }

    .legend-dot {
      width: 9px;
      height: 9px;
      border-radius: 50%;
      display: inline-block;
      margin-right: 4px;
      vertical-align: middle;
    }

    .legend-dot.yours { background: var(--accent-gold); }
    .legend-dot.taken { background: var(--bg-card-soft); border: 1px solid var(--line-border); }

    .cartela-picker-scroll {
      max-height: 168px;
      overflow-y: auto;
      padding: 5px;
      border-radius: 11px;
      background: rgba(6, 22, 26, 0.45);
    }

    .cartela-grid {
      display: grid;
      grid-template-columns: repeat(8, 1fr);
      gap: 4px;
    }

    .cartela-circle {
      aspect-ratio: 1 / 1;
      border-radius: 50%;
      background: var(--bg-card-soft);
      border: 1px solid var(--line-border);
      color: var(--text-main);
      font-size: 0.7rem;
      font-weight: 800;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      user-select: none;
    }

    .cartela-circle.selected {
      background: var(--accent-gold);
      color: #111827;
      border-color: #fff;
      font-weight: 900;
    }

    .cartela-circle.taken {
      background: rgba(100, 116, 139, 0.16);
      color: #64748b;
      cursor: not-allowed;
      text-decoration: line-through;
    }

    .mini-preview-strip {
      display: flex;
      gap: 8px;
      overflow-x: auto;
      padding-bottom: 3px;
      margin-top: 6px;
    }

    .mini-cartela-card {
      min-width: 140px;
      background: #f8fafc;
      color: #0f172a;
      border-radius: 11px;
      overflow: hidden;
      border: 2px solid var(--accent-gold);
      flex-shrink: 0;
    }

    .mini-cartela-top {
      background: repeating-linear-gradient(
        135deg,
        var(--accent-gold) 0px,
        var(--accent-gold) 8px,
        #0f766e 8px,
        #0f766e 16px
      );
      height: 5px;
    }

    .mini-cartela-hdr {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 3px 7px 1px;
      font-size: 0.68rem;
      font-weight: 900;
    }

    .mini-5x5 {
      display: grid;
      grid-template-columns: repeat(5, 1fr);
      gap: 2px;
      padding: 3px 6px 6px;
    }

    .mini-cell {
      aspect-ratio: 1 / 1;
      border-radius: 50%;
      background: #e2e8f0;
      color: #0f172a;
      font-size: 0.54rem;
      font-weight: 800;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .mini-cell.star,
    .mini-cell.hit {
      background: #0f766e;
      color: #fff;
    }

    .btn-gold {
      width: 100%;
      background: var(--accent-gold);
      color: #111827;
      font-weight: 900;
      font-size: 0.92rem;
      border: none;
      border-radius: 12px;
      padding: 10px 14px;
      cursor: pointer;
    }

    .btn-gold:hover { background: var(--accent-gold-hover); }

    .btn-secondary-dark {
      background: var(--bg-card-soft);
      color: var(--text-main);
      border: 1px solid var(--line-border);
      border-radius: 10px;
      font-weight: 700;
      cursor: pointer;
    }

    .lobby-actions-row {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 8px;
      margin-top: 8px;
    }

    .caller-card {
      background: var(--bg-card);
      border: 1px solid var(--line-border);
      border-radius: 15px;
      padding: 9px 10px 7px;
      margin-bottom: 7px;
      text-align: center;
    }

    .featured-ball-ring {
      width: 80px;
      height: 80px;
      border-radius: 50%;
      margin: 0 auto 7px;
      padding: 6px;
      background: conic-gradient(
        #ef4444 0deg 60deg,
        #f59e0b 60deg 120deg,
        #22c55e 120deg 180deg,
        #06b6d4 180deg 240deg,
        #3b82f6 240deg 300deg,
        #a855f7 300deg 360deg
      );
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .featured-ball-core {
      width: 100%;
      height: 100%;
      border-radius: 50%;
      background: #0c272c;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      line-height: 1;
    }

    .featured-ball-letter {
      font-size: 0.7rem;
      font-weight: 900;
      color: #c084fc;
      margin-bottom: 1px;
    }

    .featured-ball-num {
      font-size: 1.55rem;
      font-weight: 900;
      color: #ffffff;
    }

    .recent-balls-row {
      display: flex;
      gap: 5px;
      justify-content: center;
      align-items: center;
      flex-wrap: nowrap;
      margin-bottom: 7px;
    }

    .recent-ball {
      width: 27px;
      height: 27px;
      border-radius: 50%;
      background: #0d2b31;
      border: 1.5px solid var(--accent-gold);
      color: #ffffff;
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: 900;
      font-size: 0.7rem;
      flex-shrink: 0;
    }

    .stats-strip-3 {
      display: grid;
      grid-template-columns: repeat(3, 1fr) auto;
      gap: 6px;
      align-items: center;
      border-top: 1px solid var(--line-border);
      padding-top: 5px;
      font-size: 0.74rem;
    }

    .stats-strip-3 strong {
      display: block;
      font-size: 0.86rem;
      font-weight: 900;
      color: #fff;
      line-height: 1.1;
    }

    .stats-strip-3 span.lbl {
      font-size: 0.62rem;
      color: var(--text-muted);
      line-height: 1.1;
    }

    .play-cartelas-list {
      display: flex;
      flex-direction: column;
      gap: 7px;
      margin-bottom: 7px;
    }

    .light-cartela-box {
      background: #f8fafc;
      color: #0f172a;
      border-radius: 13px;
      overflow: hidden;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.25);
    }

    .light-cartela-box.has-win {
      border: 2px solid var(--accent-gold);
    }

    .light-cartela-hdr {
      display: flex;
      justify-content: space-between;
      align-items: center;
      font-size: 0.74rem;
      font-weight: 900;
      padding: 4px 9px;
    }

    .bingo-5col {
      display: grid;
      grid-template-columns: repeat(5, 1fr);
      gap: 3px;
      padding: 0 7px 6px;
    }

    .bingo-head {
      text-align: center;
      font-weight: 900;
      font-size: 0.7rem;
      color: #fff;
      border-radius: 6px;
      padding: 2px 0;
    }

    .bingo-cell {
      height: 27px;
      border-radius: 7px;
      background: #e2e8f0;
      color: #0f172a;
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: 800;
      font-size: 0.76rem;
      line-height: 1;
      cursor: pointer;
    }

    .bingo-cell.free,
    .bingo-cell.marked {
      background: #0f766e;
      color: #ffffff;
      font-weight: 900;
    }

    .bingo-cell.hint-ready {
      box-shadow: inset 0 0 0 2px #f59e0b;
      background: #fef3c7;
      color: #111827;
    }

    .bingo-cell.win-highlight {
      background: var(--accent-gold);
      color: #111827;
      border: 2px solid #0f172a;
      font-weight: 900;
    }

    .master-rows-wrap {
      background: var(--bg-card);
      border: 1px solid var(--line-border);
      border-radius: 11px;
      padding: 5px 6px;
      margin-bottom: 7px;
    }

    .master-letter-row {
      display: grid;
      grid-template-columns: 17px repeat(15, 1fr);
      gap: 2px;
      align-items: center;
      margin-bottom: 2px;
    }

    .master-letter-row:last-child { margin-bottom: 0; }

    .master-row-tag {
      height: 14px;
      border-radius: 4px;
      font-size: 0.6rem;
      font-weight: 900;
      color: #fff;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .master-num-pill {
      height: 14px;
      border-radius: 4px;
      background: rgba(255, 255, 255, 0.08);
      color: var(--text-muted);
      font-size: 0.54rem;
      font-weight: 700;
      display: flex;
      align-items: center;
      justify-content: center;
      line-height: 1;
    }

    .master-num-pill.called {
      background: var(--accent-gold);
      color: #111827;
      font-weight: 900;
    }

    .playroom-footer-bar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 6px;
      margin-bottom: 6px;
      padding: 0 2px;
    }

    .lobby-hero-card {
      background: var(--bg-card);
      border: 1px solid var(--line-border);
      border-radius: 15px;
      padding: 10px 12px;
      margin-bottom: 8px;
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .countdown-ring {
      width: 62px;
      height: 62px;
      border-radius: 50%;
      background: conic-gradient(var(--accent-gold) 0deg, rgba(255, 255, 255, 0.14) 0deg);
      display: flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
      padding: 5px;
    }

    .countdown-ring-inner {
      width: 100%;
      height: 100%;
      border-radius: 50%;
      background: var(--bg-card);
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: 900;
      font-size: 0.96rem;
      color: #fff;
    }

    .wallet-grid-2 {
      display: grid;
      grid-template-columns: 1fr;
      gap: 10px;
      margin-bottom: 10px;
    }

    .wallet-action-btn {
      padding: 11px;
      border-radius: 13px;
      font-weight: 800;
      border: none;
      cursor: pointer;
    }

    .wallet-action-btn.withdraw {
      width: 100%;
      background: var(--bg-card-soft);
      color: #fff;
      border: 1px solid var(--line-border);
    }

    .profile-badge-circle {
      width: 56px;
      height: 56px;
      border-radius: 50%;
      background: var(--accent-gold);
      color: #111827;
      font-weight: 900;
      font-size: 1.4rem;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 8px;
    }

    .modal-backdrop-custom {
      position: fixed;
      inset: 0;
      background: rgba(0, 0, 0, 0.78);
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 14px;
      z-index: 100;
    }

    .modal-box-custom {
      width: 100%;
      max-width: 340px;
      background: var(--bg-card);
      border: 1px solid rgba(245, 183, 0, 0.55);
      border-radius: 18px;
      padding: 13px;
      text-align: center;
    }

    .winner-top-name {
      font-size: 1.3rem;
      font-weight: 900;
      color: #ffffff;
      margin-top: 2px;
    }

    .winning-board-card {
      background: #f8fafc;
      color: #0f172a;
      border-radius: 13px;
      overflow: hidden;
      margin: 8px 0 10px;
      border: 2px solid var(--accent-gold);
    }

    .bottom-nav {
      position: fixed;
      bottom: 8px;
      left: 10px;
      right: 10px;
      height: 54px;
      background: #143d45;
      border: 1px solid rgba(255, 255, 255, 0.14);
      border-radius: 18px;
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      padding: 4px;
      gap: 4px;
      z-index: 50;
      box-shadow: 0 8px 20px rgba(0, 0, 0, 0.42);
    }

    .nav-tab {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      font-weight: 800;
      font-size: 0.76rem;
      color: var(--text-muted);
      border-radius: 14px;
      cursor: pointer;
    }

    .nav-tab .nav-gem { font-size: 0.48rem; opacity: 0; margin-top: 1px; }
    .nav-tab.active {
      background: var(--accent-gold);
      color: #111827;
      transform: translateY(-2px);
    }
    .nav-tab.active .nav-gem { opacity: 1; }
  </style>
</head>
<body>
  <header class="top-bar">
    <div class="brand-pill">
      <span class="brand-diamond"></span>
      <span>Smart Bingo</span>
    </div>
    <div class="balance-box" onclick="switchTab('wallet')">
      <span class="balance-label">Balance</span>
      <button type="button" class="balance-pill" id="balance-display">0.00 ETB</button>
    </div>
  </header>
  <div class="top-stripe"></div>

  <!-- SHARED GAME HUD MENU BAR (Visible on Lobby, Waiting & Playroom) -->
  <div id="shared-game-hud" class="container d-none" style="padding-left:10px;padding-right:10px;margin-top:6px;">
    <div class="hud-stats-bar">
      <div class="hud-stat">
        <span class="hud-stat-lbl">Game</span>
        <span class="hud-stat-val" id="hud-game-code">--</span>
      </div>
      <div class="hud-stat">
        <span class="hud-stat-lbl">Derash</span>
        <span class="hud-stat-val" id="hud-derash">0.00</span>
      </div>
      <div class="hud-stat">
        <span class="hud-stat-lbl">Bonus</span>
        <span class="hud-stat-val" id="hud-bonus">0</span>
      </div>
      <div class="hud-stat">
        <span class="hud-stat-lbl">Bet</span>
        <span class="hud-stat-val" id="hud-bet">0</span>
      </div>
      <div class="hud-stat">
        <span class="hud-stat-lbl">Calls</span>
        <span class="hud-stat-val" id="hud-calls">0</span>
      </div>
      <button type="button" class="hud-hint-btn" id="hud-hint-btn" onclick="toggleHintMode()">Hint ON</button>
    </div>

    <div class="hud-calls-controls">
      <div class="hud-recent-pills">
        <span class="hud-call-pill" id="hud-call-prev2">--</span>
        <span class="hud-call-pill" id="hud-call-prev1">--</span>
        <span class="hud-call-pill current" id="hud-call-now">--</span>
      </div>

      <div class="hud-toggles">
        <div class="hud-toggle-item">
          <span>Auto</span>
          <label class="hud-switch">
            <input type="checkbox" id="hud-auto-switch" checked onchange="syncAutoModeFromHud(this.checked)">
            <span class="hud-slider"></span>
          </label>
        </div>
        <div class="hud-toggle-item">
          <span id="hud-sound-label">ON</span>
          <button type="button" class="btn-secondary-dark" style="padding:3px 7px;font-size:0.74rem;" id="hud-sound-btn" onclick="toggleSound()">🔊</button>
        </div>
      </div>
    </div>
  </div>

  <!-- SCREEN 1: CHOOSE TABLE & CARTELAS -->
  <section id="screen-game" class="container" style="padding-left:10px;padding-right:10px;">
    <h1 class="section-title">Choose a table</h1>
    <p class="section-sub">
      Pick up to 3 cartelas. 15s countdown starts once held. 1 line wins 80% Derash (20% fee); 2 closing together share.
    </p>

    <div class="onboarding-strip">
      <div class="onboarding-step-text">1. Share invite &bull; 2. Deposit ETB &bull; 3. Pick cartela</div>
      <div class="onboarding-btns">
        <button type="button" class="btn-secondary-dark" style="padding:5px 9px;font-size:0.72rem;" onclick="shareInviteLink()">Share</button>
        <button type="button" class="btn-gold" style="width:auto;padding:5px 10px;font-size:0.72rem;" onclick="toggleDepositBox(true)">+ Deposit</button>
      </div>
    </div>

    <div id="simple-deposit-box" class="card-panel d-none" style="border-color: var(--accent-gold);">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
        <strong style="color:var(--accent-gold);font-size:0.9rem;">Deposit (Sent for Approval)</strong>
        <button type="button" class="btn-secondary-dark" style="padding:2px 8px;font-size:0.72rem;" onclick="toggleDepositBox(false)">Close</button>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:8px;">
        <button type="button" id="pick-telebirr" class="btn-gold" style="padding:7px;font-size:0.8rem;" onclick="chooseDepositMethod('telebirr')">
          Telebirr
        </button>
        <button type="button" id="pick-bank" class="btn-secondary-dark" style="padding:7px;font-size:0.8rem;" onclick="chooseDepositMethod('bank')">
          Bank Account
        </button>
      </div>

      <div id="selected-method-card" style="background:#0b2429;border:1px solid var(--line-border);border-radius:10px;padding:8px 10px;margin-bottom:8px;">
        <div style="font-size:0.72rem;color:var(--text-muted);" id="selected-method-hint">
          Copy Telebirr number, pay (min 10 ETB), then paste SMS below for approval:
        </div>
        <div style="display:flex;justify-content:space-between;align-items:center;margin-top:4px;gap:8px;">
          <strong id="selected-account-number" style="color:var(--accent-gold);font-size:0.95rem;letter-spacing:0.5px;">0917461538</strong>
          <button type="button" class="btn-secondary-dark" style="padding:4px 10px;font-size:0.74rem;" onclick="copySelectedAccount()">
            Copy
          </button>
        </div>
        <div style="font-size:0.7rem;color:var(--text-muted);margin-top:2px;" id="selected-account-holder">LALISA SHAFE</div>
      </div>

      <input type="number" id="dep-amt" class="form-control form-control-sm mb-2"
             style="background:#0b2429;color:#fff;border-color:var(--line-border);"
             placeholder="Amount in ETB (min 10)" min="10" step="0.01" />
      <textarea id="dep-msg" rows="2" class="form-control form-control-sm mb-2"
                style="background:#0b2429;color:#fff;border-color:var(--line-border);"
                placeholder="Paste your Telebirr or Bank SMS/message here..."></textarea>

      <button type="button" class="btn-gold" style="padding:8px;font-size:0.84rem;" onclick="sendDepositForApproval()">
        Submit for Approval
      </button>
    </div>

    <label class="table-card selected" style="border-left:5px solid #22c55e;" onclick="selectTable(10, this)">
      <input type="radio" name="stake" value="10" checked />
      <div class="table-big-amt">10</div>
      <div style="flex:1;">
        <div class="table-meta-title">ETB per cartela</div>
        <div class="table-meta-sub">1 line to win &bull; 80% Derash &bull; 20% fee</div>
      </div>
      <span class="radio-ring"></span>
    </label>

    <label class="table-card" style="border-left:5px solid #38bdf8;" onclick="selectTable(20, this)">
      <input type="radio" name="stake" value="20" />
      <div class="table-big-amt">20</div>
      <div style="flex:1;">
        <div class="table-meta-title">ETB per cartela</div>
        <div class="table-meta-sub">1 line to win &bull; 80% Derash &bull; 20% fee</div>
      </div>
      <span class="radio-ring"></span>
    </label>

    <label class="table-card" style="border-left:5px solid #ef4444;" onclick="selectTable(50, this)">
      <input type="radio" name="stake" value="50" />
      <div class="table-big-amt">50</div>
      <div style="flex:1;">
        <div class="table-meta-title">ETB per cartela</div>
        <div class="table-meta-sub">1 line to win &bull; 80% Derash &bull; 20% fee</div>
      </div>
      <span class="radio-ring"></span>
    </label>

    <div class="card-panel">
      <div style="display:flex;justify-content:space-between;align-items:center;">
        <div style="font-weight:800;font-size:0.82rem;">Stake <span id="active-stake-label">10</span> ETB / cartela</div>
        <div style="font-size:0.76rem;color:var(--accent-gold);font-weight:800;" id="setup-prize-pool">Derash: 0.00 ETB</div>
      </div>
      <div class="legend-row">
        <span><i class="legend-dot yours"></i>Yours</span>
        <span><i class="legend-dot taken"></i>Taken</span>
      </div>
      <div class="cartela-picker-scroll">
        <div id="cartela-grid-picker" class="cartela-grid"></div>
      </div>
      <div class="section-sub" id="selected-cartela-info" style="margin:7px 0 3px;font-size:0.74rem;">
        Your cartelas (0/3). Tap a number again to remove it.
      </div>
      <div id="selected-cartelas-preview" class="mini-preview-strip"></div>
    </div>

    <div class="lobby-actions-row" style="margin-top:0;">
      <button type="button" id="play-btn" class="btn-gold" onclick="joinSelectedTable()">Play Bingo</button>
      <button type="button" class="btn-secondary-dark" style="padding:10px 12px;font-size:0.86rem;" onclick="toggleDepositBox(true)">Deposit ETB</button>
    </div>
  </section>

  <!-- SCREEN 2: LOBBY WAITING (ACTIVE GAME VISITOR) -->
  <section id="screen-wait-active" class="container d-none" style="padding-left:10px;padding-right:10px;">
    <h1 class="section-title" style="font-size:1.15rem;margin-top:6px;">Next Round Queue</h1>
    <p class="section-sub" id="wait-active-banner" style="font-size:0.74rem;margin-bottom:6px;">Please wait until this game ends; you will start in the next round.</p>

    <div class="caller-card">
      <div class="featured-ball-ring">
        <div class="featured-ball-core">
          <span class="featured-ball-letter" id="wait-featured-letter">--</span>
          <span class="featured-ball-num" id="wait-featured-num">--</span>
        </div>
      </div>
      <div class="recent-balls-row" id="wait-recent-balls"></div>
      <div class="stats-strip-3">
        <div><strong id="wait-derash">0.00</strong><span class="lbl">Derash (80%)</span></div>
        <div><strong id="wait-calls">0/75</strong><span class="lbl">called</span></div>
        <div><strong id="wait-game-code">--</strong><span class="lbl">game</span></div>
        <button type="button" class="btn-secondary-dark" style="padding:4px 8px;font-size:0.7rem;" onclick="leaveToSetup()">Tables</button>
      </div>
    </div>

    <div id="wait-master-grid" class="master-rows-wrap"></div>

    <div class="hud-bottom-bar">
      <button type="button" class="hud-pill-btn refresh" onclick="refreshCurrentGameState()">Refresh</button>
      <button type="button" class="hud-pill-btn leave" onclick="leaveToSetup()">Leave</button>
    </div>
  </section>

  <!-- SCREEN 3: LOBBY 15s COUNTDOWN -->
  <section id="screen-lobby" class="container d-none" style="padding-left:10px;padding-right:10px;">
    <h1 class="section-title" style="font-size:1.2rem;margin-top:6px;">Starting Soon</h1>
    <div class="lobby-hero-card">
      <div class="countdown-ring" id="lobby-countdown-ring">
        <div class="countdown-ring-inner" id="lobby-timer">15s</div>
      </div>
      <div style="flex:1;">
        <div style="font-size:0.7rem;color:var(--text-muted);font-weight:700;">Derash prize (80% pool &bull; 20% fee)</div>
        <div style="font-size:1.35rem;font-weight:900;color:var(--accent-gold);line-height:1.1;" id="lobby-prize-pool">0.00 ETB</div>
        <div style="font-size:0.74rem;color:var(--text-muted);margin-top:2px;" id="lobby-player-count">Players Joined: 1</div>
      </div>
    </div>
    <div class="card-panel">
      <div style="font-weight:800;font-size:0.8rem;margin-bottom:3px;">Your Reserved Cartelas</div>
      <div id="lobby-cartelas-preview" class="mini-preview-strip"></div>
    </div>
    <div class="hud-bottom-bar">
      <button type="button" class="hud-pill-btn refresh" onclick="refreshCurrentGameState()">Refresh</button>
      <button type="button" class="hud-pill-btn leave" onclick="leaveToSetup()">Leave</button>
    </div>
  </section>

  <!-- SCREEN 4: ACTIVE PLAYROOM -->
  <section id="screen-playroom" class="container d-none" style="padding-left:10px;padding-right:10px;">
    <div class="caller-card" style="margin-top:6px;">
      <div class="featured-ball-ring">
        <div class="featured-ball-core">
          <span class="featured-ball-letter" id="play-featured-letter">--</span>
          <span class="featured-ball-num" id="play-featured-num">--</span>
        </div>
      </div>

      <div class="recent-balls-row" id="play-recent-balls"></div>

      <div class="stats-strip-3">
        <div><strong id="play-derash">0</strong><span class="lbl">Derash (80%)</span></div>
        <div><strong id="play-calls">0/75</strong><span class="lbl">called</span></div>
        <div><strong id="play-cartelas-count">1</strong><span class="lbl">cartelas</span></div>
        <button id="sound-toggle" class="btn-secondary-dark" style="width:28px;height:28px;border-radius:50%;font-size:0.74rem;padding:0;" onclick="toggleSound()">🔊</button>
      </div>
    </div>

    <div id="play-cartelas-container" class="play-cartelas-list"></div>

    <div id="play-master-grid" class="master-rows-wrap"></div>

    <div class="playroom-footer-bar">
      <label style="display:flex;align-items:center;gap:5px;font-size:0.74rem;cursor:pointer;margin:0;">
        <input type="checkbox" id="auto-checkbox" checked onchange="syncAutoModeFromPlayroom(this.checked)">
        <span>Auto <strong id="auto-status-label" style="color:#4ade80;">ON</strong></span>
      </label>
      <span style="font-size:0.7rem;color:var(--text-muted);">Game <strong id="play-game-code">--</strong></span>
    </div>

    <div class="hud-bottom-bar">
      <button type="button" class="hud-pill-btn refresh" onclick="refreshCurrentGameState()">Refresh</button>
      <button type="button" class="hud-pill-btn leave" onclick="leaveToSetup()">Leave</button>
    </div>
  </section>

  <!-- SCREEN 5: HISTORY -->
  <section id="screen-history" class="container d-none">
    <h1 class="section-title">Game History</h1>
    <div class="card-panel" id="history-list">
      <p class="section-sub" style="margin:0;text-align:center;">No recent games recorded yet.</p>
    </div>
  </section>

  <!-- SCREEN 6: WALLET -->
  <section id="screen-wallet" class="container d-none">
    <h1 class="section-title">Wallet</h1>
    <div class="card-panel">
      <div style="font-size:1.8rem;font-weight:900;" id="wallet-withdrawable">0.00 ETB</div>
      <div style="color:var(--accent-green);font-weight:700;font-size:0.84rem;margin-bottom:8px;">Can be withdrawn</div>
      <div style="display:flex;justify-content:space-between;border-top:1px solid var(--line-border);padding-top:8px;font-size:0.86rem;">
        <span style="color:var(--text-muted);">Play credits</span>
        <strong id="wallet-balance">0.00 ETB</strong>
      </div>
    </div>

    <div class="wallet-grid-2">
      <button class="wallet-action-btn withdraw" onclick="requestWithdrawal()">Withdraw ↑</button>
    </div>
  </section>

  <!-- SCREEN 7: PROFILE -->
  <section id="screen-profile" class="container d-none">
    <h1 class="section-title">Profile</h1>
    <div class="card-panel" style="text-align:center;">
      <div class="profile-badge-circle" id="profile-avatar">P</div>
      <div style="font-size:1.15rem;font-weight:800;" id="profile-name">Player</div>
      <div style="color:var(--accent-green);font-size:0.82rem;margin-top:2px;">Active player</div>
      <div style="color:var(--text-muted);font-size:0.76rem;margin-top:4px;">ID: <span id="profile-id">--</span></div>
      <div style="margin-top:10px;">
        <button type="button" class="btn-gold" style="padding:8px 12px;font-size:0.82rem;" onclick="shareInviteLink()">
          Copy Invite Link
        </button>
      </div>
    </div>
  </section>

  <!-- WINNER MODAL WITH PLAY AGAIN + LEAVE LOBBY -->
  <div id="winner-modal" class="modal-backdrop-custom d-none">
    <div class="modal-box-custom">
      <div style="color:var(--text-muted);font-weight:800;font-size:0.82rem;">Bingo Winner</div>
      <div id="winner-top-name" class="winner-top-name">Winner</div>
      <div id="winner-list-banner" style="color:var(--accent-gold);font-weight:900;font-size:0.96rem;margin-top:2px;">0.00 ETB</div>

      <div class="winning-board-card">
        <div class="top-stripe"></div>
        <div class="light-cartela-hdr">
          <span>Winning cartela</span>
          <span id="winner-board-title">#--</span>
        </div>
        <div class="bingo-5col" style="padding-bottom:3px;gap:2px;">
          <div class="bingo-head" style="background:#f59e0b;">B</div>
          <div class="bingo-head" style="background:#ef4444;">I</div>
          <div class="bingo-head" style="background:#06b6d4;">N</div>
          <div class="bingo-head" style="background:#22c55e;">G</div>
          <div class="bingo-head" style="background:#a855f7;">O</div>
        </div>
        <div id="winner-board-grid" class="bingo-5col"></div>
      </div>

      <div class="lobby-actions-row">
        <button type="button" class="btn-gold" style="padding:8px;font-size:0.84rem;" onclick="playAgainFromModal()">Play Again</button>
        <button type="button" class="btn-secondary-dark" style="padding:8px;font-size:0.84rem;" onclick="leaveLobbyFromModal()">Leave Lobby</button>
      </div>
    </div>
  </div>

  <!-- BOTTOM NAVIGATION -->
  <nav class="bottom-nav">
    <div class="nav-tab active" onclick="switchTab('game')" id="nav-game">
      <span>Game</span>
      <span class="nav-gem">◆</span>
    </div>
    <div class="nav-tab" onclick="switchTab('history')" id="nav-history">
      <span>History</span>
      <span class="nav-gem">◆</span>
    </div>
    <div class="nav-tab" onclick="switchTab('wallet')" id="nav-wallet">
      <span>Wallet</span>
      <span class="nav-gem">◆</span>
    </div>
    <div class="nav-tab" onclick="switchTab('profile')" id="nav-profile">
      <span>Profile</span>
      <span class="nav-gem">◆</span>
    </div>
  </nav>

  <script>
    function getWebApp() {
      return (window.Telegram && window.Telegram.WebApp) ? window.Telegram.WebApp : null;
    }

    const tg = getWebApp();
    if (tg) {
      try { tg.ready(); } catch (_) {}
      try { tg.expand(); } catch (_) {}
    }

    function getOrCreateFallbackPlayerId() {
      const existing = sessionStorage.getItem('Smart_bingo_guest_id')
        || localStorage.getItem('Smart_bingo_guest_id');
      if (existing) return existing;

      const randomSuffix = String(Math.floor(10000000 + Math.random() * 89999999));
      const fallbackId = '90' + randomSuffix;
      sessionStorage.setItem('Smart_bingo_guest_id', fallbackId);
      localStorage.setItem('Smart_bingo_guest_id', fallbackId);
      return fallbackId;
    }

    function extractTelegramUserFromInitData() {
      const liveTg = getWebApp();
      if (liveTg && liveTg.initDataUnsafe && liveTg.initDataUnsafe.user && liveTg.initDataUnsafe.user.id) {
        return liveTg.initDataUnsafe.user;
      }
      try {
        const hashParams = new URLSearchParams(window.location.hash.replace(/^#/, ''));
        const searchParams = new URLSearchParams(window.location.search);
        const rawInit = (liveTg && typeof liveTg.initData === 'string' && liveTg.initData)
          ? liveTg.initData
          : (hashParams.get('tgWebAppData') || searchParams.get('tgWebAppData') || '');
        if (rawInit) {
          const params = new URLSearchParams(rawInit);
          const userJson = params.get('user');
          if (userJson) {
            const parsed = JSON.parse(userJson);
            if (parsed && parsed.id) return parsed;
          }
        }
      } catch (_) {}
      return null;
    }

    function getUserId() {
      const u = extractTelegramUserFromInitData();
      if (u && u.id) {
        const id = String(u.id).replace(/\D+/g, '');
        if (id) {
          sessionStorage.removeItem('Smart_bingo_guest_id');
          localStorage.removeItem('Smart_bingo_guest_id');
          localStorage.removeItem('Smart_bingo_saved_tg_id');
          sessionStorage.setItem('Smart_bingo_tg_id', id);
          localStorage.setItem('Smart_bingo_tg_id', id);
          return id;
        }
      }

      const p = new URLSearchParams(window.location.search);
      for (const key of ['telegram_id', 'tg_id', 'user_id', 'id']) {
        if (p.has(key)) {
          const id = String(p.get(key) || '').replace(/\D+/g, '');
          if (id) {
            sessionStorage.removeItem('Smart_bingo_guest_id');
            localStorage.removeItem('Smart_bingo_guest_id');
            sessionStorage.setItem('Smart_bingo_tg_id', id);
            localStorage.setItem('Smart_bingo_tg_id', id);
            return id;
          }
        }
      }

      const cachedReal = sessionStorage.getItem('Smart_bingo_tg_id') || localStorage.getItem('Smart_bingo_tg_id');
      if (cachedReal) return cachedReal;

      if (!getWebApp()) {
        return getOrCreateFallbackPlayerId();
      }

      return '';
    }

    function getReferrerId() {
      const liveTg = getWebApp();
      const p = new URLSearchParams(window.location.search);
      const raw = p.get('start') || p.get('ref') || (liveTg && liveTg.initDataUnsafe && liveTg.initDataUnsafe.start_param) || '';
      const cleaned = raw.replace(/^ref[_-]?/i, '').replace(/\D+/g, '');
      if (cleaned) { localStorage.setItem('Smart_bingo_ref_id', cleaned); return cleaned; }
      return localStorage.getItem('Smart_bingo_ref_id') || '';
    }

    function resolveDisplayName() {
      const u = extractTelegramUserFromInitData();
      if (u) {
        const full = [u.first_name, u.last_name].filter(Boolean).join(' ').trim();
        if (full) { sessionStorage.setItem('Smart_bingo_player_name', full); return full; }
        if (u.username) { sessionStorage.setItem('Smart_bingo_player_name', u.username); return u.username; }
      }
      const p = new URLSearchParams(window.location.search);
      const qName = (p.get('first_name') || p.get('name') || '').trim();
      if (qName) { sessionStorage.setItem('Smart_bingo_player_name', qName); return qName; }
      return sessionStorage.getItem('Smart_bingo_player_name') || 'Player';
    }

    let telegramId = getUserId();
    const referrerId = getReferrerId();
    let user = extractTelegramUserFromInitData();
    let playerName = resolveDisplayName();

    let balance = 0.00;
    let selectedStake = 10;
    let selectedCartelaNumbers = [];
    let lastJoinedCartelas = [];
    let takenCartelas = [];
    let activePlayCartelas = [];
    let currentRoomId = null;
    let currentGameCode = '--';
    let currentDerash = 0;
    let calledNumbers = [];
    let lastAnnouncedNumber = null;
    let autoMode = true;
    let hintMode = true;
    let winnerModalShownForRoom = null;
    let roomPollInterval = null;
    let gameHistory = [];
    let soundEnabled = true;
    let audioCtx = null;
    let isJoiningTable = false;

    function updateHudMenu(room) {
      const hud = document.getElementById('shared-game-hud');
      const onGameScreen = ['lobby', 'wait-active', 'playroom'].includes(
        ['game', 'wait-active', 'lobby', 'playroom', 'history', 'wallet', 'profile']
          .find(s => !document.getElementById(`screen-${s}`)?.classList.contains('d-none')) || ''
      );
      if (!hud) return;
      hud.classList.toggle('d-none', !onGameScreen);

      const code = (room && room.game_code) ? room.game_code : currentGameCode;
      const derash = (room && room.derash !== undefined) ? Number(room.derash) : Number(currentDerash || 0);
      const bonus = (room && room.bonus !== undefined) ? Number(room.bonus) : 0;
      const bet = (room && room.bet !== undefined)
        ? Number(room.bet)
        : (selectedCartelaNumbers.length * selectedStake);
      const callsArr = (room && Array.isArray(room.called_numbers)) ? room.called_numbers : calledNumbers;
      const callsCount = (room && room.calls_count !== undefined) ? Number(room.calls_count) : callsArr.length;

      document.getElementById('hud-game-code').textContent = code || '--';
      document.getElementById('hud-derash').textContent = derash.toFixed(2);
      document.getElementById('hud-bonus').textContent = String(bonus);
      document.getElementById('hud-bet').textContent = String(Math.round(bet));
      document.getElementById('hud-calls').textContent = String(callsCount);

      const n0 = callsArr.length >= 1 ? callsArr[callsArr.length - 1] : null;
      const n1 = callsArr.length >= 2 ? callsArr[callsArr.length - 2] : null;
      const n2 = callsArr.length >= 3 ? callsArr[callsArr.length - 3] : null;

      document.getElementById('hud-call-prev2').textContent = n2 ? `${getBallLetter(n2)}${n2}` : '--';
      document.getElementById('hud-call-prev1').textContent = n1 ? `${getBallLetter(n1)}${n1}` : '--';
      document.getElementById('hud-call-now').textContent = n0 ? `${getBallLetter(n0)}${n0}` : '--';
    }

    function toggleHintMode() {
      hintMode = !hintMode;
      const btn = document.getElementById('hud-hint-btn');
      if (btn) {
        btn.textContent = hintMode ? 'Hint ON' : 'Hint OFF';
        btn.classList.toggle('is-off', !hintMode);
      }
      document.body.classList.toggle('hints-off', !hintMode);
    }

    function syncAutoModeFromHud(checked) {
      autoMode = Boolean(checked);
      const cb = document.getElementById('auto-checkbox');
      if (cb) cb.checked = autoMode;
      const label = document.getElementById('auto-status-label');
      if (label) {
        label.textContent = autoMode ? 'ON' : 'OFF';
        label.style.color = autoMode ? '#4ade80' : '#ff8c00';
      }
      if (autoMode) renderPlayroomScreen({ game_code: currentGameCode, derash: currentDerash, called_numbers: calledNumbers });
    }

    function syncAutoModeFromPlayroom(checked) {
      autoMode = Boolean(checked);
      const hudSw = document.getElementById('hud-auto-switch');
      if (hudSw) hudSw.checked = autoMode;
      const label = document.getElementById('auto-status-label');
      if (label) {
        label.textContent = autoMode ? 'ON' : 'OFF';
        label.style.color = autoMode ? '#4ade80' : '#ff8c00';
      }
      if (autoMode) renderPlayroomScreen({ game_code: currentGameCode, derash: currentDerash, called_numbers: calledNumbers });
    }

    function refreshCurrentGameState() {
      syncBalance();
      if (currentRoomId) {
        fetch(`api.php?action=get_room_state&room_id=${encodeURIComponent(currentRoomId)}&stake=${encodeURIComponent(selectedStake)}&_t=${Date.now()}`, {
          cache: 'no-store'
        })
          .then(r => r.json())
          .then(data => {
            if (!data.success || !data.room) return;
            const room = data.room;
            updateHudMenu(room);
            if (room.status === 'finished') {
              openWinnerModal(room.room_id, room.winners || [], room);
            } else if (room.status === 'active') {
              renderPlayroomScreen(room);
            }
          })
          .catch(() => {});
      } else {
        pollSetupRoomStatus();
      }
    }

    function applyDetectedIdentity() {
      const liveTg = getWebApp();
      if (liveTg) {
        try { liveTg.ready(); } catch (_) {}
        try { liveTg.expand(); } catch (_) {}
      }
      user = extractTelegramUserFromInitData();
      const nextId = getUserId();
      if (nextId) telegramId = nextId;
      playerName = resolveDisplayName();

      const nameEl = document.getElementById('profile-name');
      const avatarEl = document.getElementById('profile-avatar');
      const idEl = document.getElementById('profile-id');
      if (nameEl) nameEl.textContent = playerName;
      if (avatarEl) avatarEl.textContent = (playerName.charAt(0) || 'P').toUpperCase();
      if (idEl) idEl.textContent = telegramId || 'Connecting...';
      if (telegramId) syncBalance();
    }

    const DEPOSIT_METHODS = {
      telebirr: {
        label: 'Telebirr',
        number: '0917461538',
        holder: 'LALISA SHAFE',
        hint: 'Copy Telebirr number, pay (min 10 ETB), then paste SMS below for approval:'
      },
      bank: {
        label: 'Bank Account (CBE)',
        number: '1000171689116',
        holder: 'LALISA SHAFE',
        hint: 'Copy CBE account number, transfer (min 10 ETB), then paste message below for approval:'
      }
    };
    let currentDepositMethod = 'telebirr';

    function toggleDepositBox(show) {
      applyDetectedIdentity();
      const box = document.getElementById('simple-deposit-box');
      if (!box) return;
      box.classList.toggle('d-none', !show);
      if (show) chooseDepositMethod(currentDepositMethod);
    }

    function chooseDepositMethod(methodKey) {
      currentDepositMethod = methodKey === 'bank' ? 'bank' : 'telebirr';
      const info = DEPOSIT_METHODS[currentDepositMethod];

      document.getElementById('pick-telebirr').className =
        currentDepositMethod === 'telebirr' ? 'btn-gold' : 'btn-secondary-dark';
      document.getElementById('pick-bank').className =
        currentDepositMethod === 'bank' ? 'btn-gold' : 'btn-secondary-dark';

      document.getElementById('selected-method-hint').textContent = info.hint;
      document.getElementById('selected-account-number').textContent = info.number;
      document.getElementById('selected-account-holder').textContent = info.holder;
    }

    function copySelectedAccount() {
      const num = document.getElementById('selected-account-number').textContent.trim();
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(num).then(() => alert(`Copied: ${num}`));
      } else {
        prompt('Copy account number:', num);
      }
    }

    function sendDepositForApproval() {
      applyDetectedIdentity();
      if (!telegramId) {
        alert('Still loading your Telegram ID. Please wait a second and try again.');
        return;
      }
      const msgEl = document.getElementById('dep-msg');
      const amtEl = document.getElementById('dep-amt');
      const fullMessage = (msgEl.value || '').trim();
      if (!fullMessage) {
        alert('Please paste your payment message first.');
        msgEl.focus();
        return;
      }

      let amount = parseFloat(amtEl.value);
      if (isNaN(amount) || amount < 10) {
        const match = fullMessage.match(/(\d+(?:\.\d{1,2})?)\s*(?:ብር|ETB)\b/i);
        if (match) {
          amount = parseFloat(match[1]);
          amtEl.value = amount.toFixed(2);
        }
      }

      if (isNaN(amount) || amount < 10) {
        alert('Minimum deposit is 10 ETB.');
        amtEl.focus();
        return;
      }

      const payload = {
        telegram_id: telegramId,
        first_name: playerName,
        method: currentDepositMethod,
        amount: amount.toFixed(2),
        full_message: fullMessage
      };

      fetch('deposit.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      })
      .then(r => r.json())
      .then(data => {
        if (data.success) {
          alert(data.message || 'Sent for approval!');
          msgEl.value = '';
          amtEl.value = '';
          toggleDepositBox(false);
          syncBalance();
        } else {
          alert(data.error || 'Could not submit deposit.');
        }
      })
      .catch(err => alert('Network error: ' + err.message));
    }

    function getBallLetter(n) {
      if (n <= 15) return 'B';
      if (n <= 30) return 'I';
      if (n <= 45) return 'N';
      if (n <= 60) return 'G';
      return 'O';
    }

    function generateDeterministicCard(cartelaNumber) {
      let seed = (cartelaNumber * 2654435761) & 0x7fffffff;
      if (seed === 0) seed = 1;
      function randInt(maxExclusive) {
        seed = (seed * 1103515245 + 12345) & 0x7fffffff;
        return seed % maxExclusive;
      }
      const ranges = [[1, 15], [16, 30], [31, 45], [46, 60], [61, 75]];
      const cols = ranges.map(([min, max]) => {
        const pool = [];
        for (let i = min; i <= max; i++) pool.push(i);
        for (let i = pool.length - 1; i > 0; i--) {
          const j = randInt(i + 1);
          [pool[i], pool[j]] = [pool[j], pool[i]];
        }
        return pool.slice(0, 5);
      });
      const out = [];
      for (let r = 0; r < 5; r++) {
        for (let c = 0; c < 5; c++) {
          out.push((r === 2 && c === 2) ? 0 : cols[c][r]);
        }
      }
      return out;
    }

    // Returns ONLY lines that are 100% closed right now (no partial/near-miss lines)
    function getClosedWinningLines(boardArr, calledSet) {
      if (!Array.isArray(boardArr) || boardArr.length !== 25) return [];
      const lines = [
        [0,1,2,3,4], [5,6,7,8,9], [10,11,12,13,14], [15,16,17,18,19], [20,21,22,23,24],
        [0,5,10,15,20], [1,6,11,16,21], [2,7,12,17,22], [3,8,13,18,23], [4,9,14,19,24],
        [0,6,12,18,24], [4,8,12,16,20],
        [0,4,20,24],
      ];
      const closed = [];
      for (const line of lines) {
        const allHit = line.every(idx => idx === 12 || calledSet.has(Number(boardArr[idx])));
        if (allHit) closed.push(line);
      }
      return closed;
    }

    function initActivePlayCartelas(numbers) {
      const list = (Array.isArray(numbers) && numbers.length > 0) ? numbers : [1];
      activePlayCartelas = list.map(num => {
        const m = Array(25).fill(false);
        m[12] = true;
        return {
          number: num,
          board: generateDeterministicCard(num),
          marked: m
        };
      });
    }

    function toggleCellMark(cartelaNum, idx) {
      if (idx === 12) return;
      const card = activePlayCartelas.find(c => c.number === cartelaNum);
      if (!card) return;
      const val = Number(card.board[idx]);
      const calledSet = new Set((Array.isArray(calledNumbers) ? calledNumbers : []).map(Number));
      if (!calledSet.has(val)) return;
      card.marked[idx] = !card.marked[idx];
      renderAllPlayroomCartelas();
    }

    function updateCountdownRing(ringId, secs, maxSecs = 15) {
      const ring = document.getElementById(ringId);
      if (!ring) return;
      const clamped = Math.max(0, Math.min(maxSecs, Number(secs) || 0));
      const deg = Math.round((clamped / maxSecs) * 360);
      ring.style.background = `conic-gradient(var(--accent-gold) ${deg}deg, rgba(255, 255, 255, 0.14) ${deg}deg 360deg)`;
    }

    function renderMiniCartelaPreviews(containerId, numbers) {
      const box = document.getElementById(containerId);
      if (!box) return;
      if (!numbers || numbers.length === 0) { box.innerHTML = ''; return; }
      const calledSet = new Set((Array.isArray(calledNumbers) ? calledNumbers : []).map(Number));
      box.innerHTML = numbers.map(num => {
        const board = generateDeterministicCard(num);
        const cellsHtml = board.map((val, idx) => {
          const isStar = idx === 12;
          const isHit = !isStar && calledSet.has(Number(val));
          return `<div class="mini-cell${isStar ? ' star' : (isHit ? ' hit' : '')}">${isStar ? '★' : val}</div>`;
        }).join('');
        return `
          <div class="mini-cartela-card">
            <div class="mini-cartela-top"></div>
            <div class="mini-cartela-hdr">
              <span>Smart Bingo</span>
              <span>#${num}</span>
            </div>
            <div class="mini-5x5">${cellsHtml}</div>
          </div>
        `;
      }).join('');
    }

    function updatePlayButtonLabel() {
      const btn = document.getElementById('play-btn');
      btn.textContent = selectedCartelaNumbers.length > 0
        ? `Play Bingo (${selectedStake * selectedCartelaNumbers.length} ETB)`
        : 'Play Bingo';
      renderMiniCartelaPreviews('selected-cartelas-preview', selectedCartelaNumbers);
    }

    function buildCartelaPickerGrid() {
      const gridContainer = document.getElementById('cartela-grid-picker');
      gridContainer.innerHTML = '';
      for (let i = 1; i <= 400; i++) {
        const isTaken = takenCartelas.includes(i);
        const isSelected = selectedCartelaNumbers.includes(i);
        const circle = document.createElement('div');
        circle.className = 'cartela-circle' + (isTaken ? ' taken' : '') + (isSelected ? ' selected' : '');
        circle.textContent = i;
        if (!isTaken) circle.onclick = () => toggleCartelaNumber(i);
        gridContainer.appendChild(circle);
      }
      document.getElementById('selected-cartela-info').textContent =
        `Your cartelas (${selectedCartelaNumbers.length}/3). Tap a number again to remove it.`;
      updatePlayButtonLabel();
    }

    function toggleCartelaNumber(num) {
      if (takenCartelas.includes(num)) return;
      const idx = selectedCartelaNumbers.indexOf(num);
      if (idx > -1) {
        selectedCartelaNumbers.splice(idx, 1);
      } else if (selectedCartelaNumbers.length < 3) {
        selectedCartelaNumbers.push(num);
      } else {
        alert('You can select a maximum of 3 cartelas per round.');
        return;
      }
      buildCartelaPickerGrid();
    }

    function selectTable(stake, element) {
      document.querySelectorAll('.table-card').forEach(el => {
        el.classList.remove('selected');
        const radio = el.querySelector('input[type="radio"]');
        if (radio) radio.checked = false;
      });
      element.classList.add('selected');
      const activeRadio = element.querySelector('input[type="radio"]');
      if (activeRadio) activeRadio.checked = true;
      selectedStake = stake;
      selectedCartelaNumbers = [];
      takenCartelas = [];
      document.getElementById('active-stake-label').textContent = stake;
      updatePlayButtonLabel();
      pollSetupRoomStatus();
    }

    function stopRoomPolling() {
      if (roomPollInterval) { clearInterval(roomPollInterval); roomPollInterval = null; }
    }

    function clearRoundSelectionState() {
      selectedCartelaNumbers = [];
      lastJoinedCartelas = [];
      takenCartelas = [];
      activePlayCartelas = [];
      calledNumbers = [];
      lastAnnouncedNumber = null;
      updatePlayButtonLabel();
    }

    function showOnlyScreen(screenName) {
      ['game', 'wait-active', 'lobby', 'playroom', 'history', 'wallet', 'profile'].forEach(s => {
        const el = document.getElementById(`screen-${s}`);
        if (el) el.classList.add('d-none');
      });
      const target = document.getElementById(`screen-${screenName}`);
      if (target) target.classList.remove('d-none');
      updateHudMenu();
    }

    function leaveToSetup() {
      stopRoomPolling();
      currentRoomId = null;
      clearRoundSelectionState();
      if ('speechSynthesis' in window) {
        try { window.speechSynthesis.cancel(); } catch (_) {}
      }
      switchTab('game');
      pollSetupRoomStatus();
    }

    function playAgainQuick() {
      leaveToSetup();
    }

    function switchTab(tab) {
      document.querySelectorAll('.bottom-nav .nav-tab').forEach(n => n.classList.remove('active'));
      const tabEl = document.getElementById(`nav-${tab}`);
      if (tabEl) tabEl.classList.add('active');
      showOnlyScreen(tab);
      if (tab === 'game') { buildCartelaPickerGrid(); pollSetupRoomStatus(); }
      else if (tab === 'history') { renderHistory(); }
      syncBalance();
    }

    function renderHistory() {
      const box = document.getElementById('history-list');
      if (gameHistory.length === 0) {
        box.innerHTML = `<p class="section-sub" style="margin:0;text-align:center;">No recent games recorded yet.</p>`;
        return;
      }
      box.innerHTML = gameHistory.map(item => `
        <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid var(--line-border);font-size:0.84rem;">
          <div><strong>Game ${item.code}</strong> <span style="color:var(--text-muted);margin-left:6px;">Cartela ${item.board}</span></div>
          <strong style="color:${item.won ? '#4ade80' : 'var(--accent-gold)'};">${item.status}</strong>
        </div>
      `).join('');
    }

    function initAudio() {
      if (!audioCtx) audioCtx = new (window.AudioContext || window.webkitAudioContext)();
      if (audioCtx.state === 'suspended') {
        audioCtx.resume().catch(() => {});
      }
    }

    function toggleSound() {
      soundEnabled = !soundEnabled;
      const btn = document.getElementById('sound-toggle');
      if (btn) btn.textContent = soundEnabled ? '🔊' : '🔇';
      const hudBtn = document.getElementById('hud-sound-btn');
      if (hudBtn) hudBtn.textContent = soundEnabled ? '🔊' : '🔇';
      const hudLbl = document.getElementById('hud-sound-label');
      if (hudLbl) hudLbl.textContent = soundEnabled ? 'ON' : 'OFF';

      if (!soundEnabled && 'speechSynthesis' in window) {
        try { window.speechSynthesis.cancel(); } catch (_) {}
      } else if (soundEnabled) {
        initAudio();
      }
    }

    function playTone(freq, type, duration, delay = 0) {
      if (!soundEnabled) return;
      initAudio();
      const osc = audioCtx.createOscillator();
      const gain = audioCtx.createGain();
      osc.type = type;
      osc.frequency.setValueAtTime(freq, audioCtx.currentTime + delay);
      gain.gain.setValueAtTime(0.16, audioCtx.currentTime + delay);
      gain.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + delay + duration);
      osc.connect(gain);
      gain.connect(audioCtx.destination);
      osc.start(audioCtx.currentTime + delay);
      osc.stop(audioCtx.currentTime + delay + duration);
    }

    function playCalledNumberFallbackTone(letter, number) {
      if (!soundEnabled) return;
      initAudio();
      const letterPitch = { B: 440, I: 493.88, N: 523.25, G: 587.33, O: 659.25 }[letter] || 523.25;
      playTone(letterPitch, 'triangle', 0.14, 0);
      playTone(letterPitch * 1.25, 'sine', 0.18, 0.12);
    }

    function announcePhrase(phrase) {
      if (!soundEnabled || !phrase) return;
      if (!('speechSynthesis' in window) || typeof SpeechSynthesisUtterance === 'undefined') {
        playCalledNumberFallbackTone('N', 50);
        return;
      }
      try {
        window.speechSynthesis.cancel();
        const ut = new SpeechSynthesisUtterance(phrase);
        ut.rate = 0.98;
        ut.pitch = 1.05;
        ut.volume = 1.0;
        window.speechSynthesis.speak(ut);
      } catch (_) {}
    }

    function announceBall(letter, number) {
      if (!soundEnabled) return;
      const phrase = `${letter} ${number}`;

      if (!('speechSynthesis' in window) || typeof SpeechSynthesisUtterance === 'undefined') {
        playCalledNumberFallbackTone(letter, number);
        return;
      }

      try {
        window.speechSynthesis.cancel();
        const ut = new SpeechSynthesisUtterance(phrase);
        ut.rate = 0.96;
        ut.pitch = 1.05;
        ut.volume = 1.0;

        let spoke = false;
        ut.onstart = () => { spoke = true; };
        ut.onerror = () => {
          if (!spoke) playCalledNumberFallbackTone(letter, number);
        };

        window.speechSynthesis.speak(ut);

        setTimeout(() => {
          if (!soundEnabled) return;
          if (!spoke && !window.speechSynthesis.speaking) {
            playCalledNumberFallbackTone(letter, number);
          }
        }, 450);
      } catch (_) {
        playCalledNumberFallbackTone(letter, number);
      }
    }

    function updateBalanceUI(newBal) {
      balance = parseFloat(newBal) || 0.00;
      const formatted = `${balance.toFixed(2)} ETB`;
      document.getElementById('balance-display').textContent = formatted;
      document.getElementById('wallet-balance').textContent = formatted;
      document.getElementById('wallet-withdrawable').textContent = formatted;
    }

    function syncBalance() {
      if (!telegramId) telegramId = getUserId();
      if (!telegramId) return;
      const tgUsername = (user && user.username) ? user.username : '';
      const params = new URLSearchParams({
        action: 'get_balance',
        telegram_id: telegramId,
        first_name: playerName,
        username: tgUsername,
        _t: String(Date.now())
      });
      if (referrerId) {
        params.set('referrer_id', referrerId);
      }
      fetch(`api.php?${params.toString()}`, {
        cache: 'no-store'
      })
        .then(r => r.json())
        .then(d => {
          if (d.success && d.balance !== undefined) {
            updateBalanceUI(d.balance);
          }
        })
        .catch(() => {});
    }

    function renderHorizontalMasterBoard(containerId, calledSet, latestNum) {
      const container = document.getElementById(containerId);
      if (!container) return;
      const rowsMeta = [
        { letter: 'B', start: 1,  color: '#f59e0b' },
        { letter: 'I', start: 16, color: '#ef4444' },
        { letter: 'N', start: 31, color: '#06b6d4' },
        { letter: 'G', start: 46, color: '#22c55e' },
        { letter: 'O', start: 61, color: '#a855f7' },
      ];
      container.innerHTML = rowsMeta.map(row => {
        let pills = '';
        for (let offset = 0; offset < 15; offset++) {
          const n = row.start + offset;
          const isCalled = calledSet.has(n);
          const cls = 'master-num-pill' + (isCalled ? ' called' : '');
          pills += `<div class="${cls}">${n}</div>`;
        }
        return `<div class="master-letter-row"><div class="master-row-tag" style="background:${row.color};">${row.letter}</div>${pills}</div>`;
      }).join('');
    }

    function renderRecentBalls(containerId, calledArr) {
      const box = document.getElementById(containerId);
      if (!box) return;
      const recent = calledArr.slice(-6).reverse();
      box.innerHTML = '';
      for (let i = 0; i < 6; i++) {
        const n = recent[i];
        const el = document.createElement('div');
        el.className = 'recent-ball';
        el.textContent = n !== undefined ? `${n}` : '--';
        box.appendChild(el);
      }
    }

    function renderAllPlayroomCartelas() {
      const container = document.getElementById('play-cartelas-container');
      if (!container) return;
      const calledSet = new Set((Array.isArray(calledNumbers) ? calledNumbers : []).map(Number));

      container.innerHTML = activePlayCartelas.map(item => {
        const closedLines = getClosedWinningLines(item.board, calledSet);
        const hasClosedLine = closedLines.length > 0;
        const winSet = new Set(closedLines.flat());

        const cellsHtml = item.board.map((rawNum, idx) => {
          const num = Number(rawNum);
          const isFree = idx === 12;
          const isCalledHit = !isFree && calledSet.has(num);
          const isMarked = isFree || (isCalledHit && Boolean(item.marked[idx]));
          const isWinCell = hasClosedLine && winSet.has(idx);
          const isHintCell = !isFree && !isMarked && !isWinCell && isCalledHit;

          const cls = 'bingo-cell' +
            (isWinCell ? ' win-highlight' : (isFree ? ' free' : (isMarked ? ' marked' : (isHintCell ? ' hint-ready' : ''))));
          const clickAttr = isCalledHit ? ` onclick="toggleCellMark(${item.number}, ${idx})"` : '';
          return `<div class="${cls}"${clickAttr}>${isFree ? '★' : num}</div>`;
        }).join('');

        return `
          <div class="light-cartela-box${hasClosedLine ? ' has-win' : ''}">
            <div class="top-stripe"></div>
            <div class="light-cartela-hdr">
              <span>Smart Bingo${hasClosedLine ? ' — BINGO!' : ''}</span>
              <span>#${item.number}</span>
            </div>
            <div class="bingo-5col" style="padding-bottom:3px;gap:2px;">
              <div class="bingo-head" style="background:#f59e0b;">B</div>
              <div class="bingo-head" style="background:#ef4444;">I</div>
              <div class="bingo-head" style="background:#06b6d4;">N</div>
              <div class="bingo-head" style="background:#22c55e;">G</div>
              <div class="bingo-head" style="background:#a855f7;">O</div>
            </div>
            <div class="bingo-5col">${cellsHtml}</div>
          </div>
        `;
      }).join('');
    }

    function openWinnerModal(roomId, winners, roomObj) {
      const key = `${roomId}:${(roomObj && roomObj.game_code) || ''}`;
      if (!roomId || winnerModalShownForRoom === key) return;
      winnerModalShownForRoom = key;
      stopRoomPolling();
      currentRoomId = null;
      syncBalance();
      announcePhrase('Bingo!');
      if (tg && tg.HapticFeedback) tg.HapticFeedback.notificationOccurred('success');

      const fallbackCartelaNum = (activePlayCartelas[0] && activePlayCartelas[0].number) || 1;
      const topNameEl = document.getElementById('winner-top-name');
      const banner = document.getElementById('winner-list-banner');

      const validWinners = Array.isArray(winners) ? winners.slice(0, 2) : [];
      const myWinnerEntry = validWinners.find(w => String(w.telegram_id) === String(telegramId)) || null;
      const didIWin = Boolean(myWinnerEntry);

      if (validWinners.length === 1) {
        const w0 = validWinners[0];
        const w0Name = (w0.name && w0.name !== 'Player')
          ? w0.name
          : (String(w0.telegram_id) === String(telegramId) ? playerName : 'Player');
        const prizeAmt = Number(w0.prize ?? (roomObj && roomObj.derash) ?? 0).toFixed(2);
        topNameEl.textContent = w0Name;
        banner.textContent = `Won ${prizeAmt} ETB (80% Derash)`;
      } else if (validWinners.length === 2) {
        const names = validWinners.map(w =>
          (w.name && w.name !== 'Player') ? w.name : (String(w.telegram_id) === String(telegramId) ? playerName : 'Player')
        );
        const shareAmt = Number(validWinners[0].prize ?? (((roomObj && roomObj.derash) || 0) / 2)).toFixed(2);
        topNameEl.textContent = `${names[0]} & ${names[1]}`;
        banner.textContent = `Shared ${shareAmt} ETB each (2 Winners)`;
      } else {
        topNameEl.textContent = 'No Winner';
        banner.textContent = 'Round Ended';
      }

      const displayWinner = myWinnerEntry || validWinners[0] || null;
      const winBoard = (displayWinner && Array.isArray(displayWinner.board) && displayWinner.board.length === 25)
        ? displayWinner.board
        : generateDeterministicCard((displayWinner && displayWinner.cartela_number) || fallbackCartelaNum);

      const calledSet = new Set((roomObj && Array.isArray(roomObj.called_numbers) ? roomObj.called_numbers : calledNumbers).map(Number));
      const rawWinLine = (displayWinner && Array.isArray(displayWinner.winning_line)) ? displayWinner.winning_line.map(Number) : [];
      const rawLineValid = rawWinLine.length > 0 && rawWinLine.every(idx => idx === 12 || calledSet.has(Number(winBoard[idx])));
      const fallbackClosed = getClosedWinningLines(winBoard, calledSet);
      const winLineSet = new Set(rawLineValid ? rawWinLine : (fallbackClosed[0] || []));

      document.getElementById('winner-board-title').textContent =
        displayWinner ? `#${displayWinner.cartela_number}` : `#${fallbackCartelaNum}`;

      const grid = document.getElementById('winner-board-grid');
      grid.innerHTML = '';
      winBoard.forEach((rawNum, idx) => {
        const num = Number(rawNum);
        const cell = document.createElement('div');
        const isFree = idx === 12;
        const isCalled = isFree || calledSet.has(num);
        const isWinCell = winLineSet.has(idx);
        cell.className = 'bingo-cell' +
          (isWinCell ? ' win-highlight' : (isFree ? ' free' : (isCalled ? ' marked' : '')));
        cell.textContent = isFree ? '★' : num;
        grid.appendChild(cell);
      });

      const playedLabel = activePlayCartelas.map(c => `#${c.number}`).join(', ') || `#${fallbackCartelaNum}`;
      const myPrizeStr = Number((myWinnerEntry && myWinnerEntry.prize) || 0).toFixed(2);
      gameHistory.unshift({
        code: currentGameCode,
        board: displayWinner ? `#${displayWinner.cartela_number}` : playedLabel,
        won: didIWin,
        status: didIWin ? `Won +${myPrizeStr} ETB` : 'Finished'
      });

      document.getElementById('winner-modal').classList.remove('d-none');
    }

    function playAgainFromModal() {
      document.getElementById('winner-modal').classList.add('d-none');
      playAgainQuick();
    }

    function leaveLobbyFromModal() {
      document.getElementById('winner-modal').classList.add('d-none');
      leaveToSetup();
    }

    function renderWaitActiveScreen(room, customMsg = '') {
      showOnlyScreen('wait-active');
      updateHudMenu(room);
      document.getElementById('wait-active-banner').textContent =
        customMsg || 'Please wait until this game ends; you will start in the next round.';
      document.getElementById('wait-game-code').textContent = room.game_code || '--';
      document.getElementById('wait-derash').textContent = Number(room.derash || 0).toFixed(2);
      const arr = Array.isArray(room.called_numbers) ? room.called_numbers : [];
      const latest = arr.length > 0 ? arr[arr.length - 1] : null;
      document.getElementById('wait-calls').textContent = `${arr.length}/75`;
      document.getElementById('wait-featured-letter').textContent = latest !== null ? getBallLetter(latest) : '--';
      document.getElementById('wait-featured-num').textContent = latest !== null ? latest : '--';
      renderRecentBalls('wait-recent-balls', arr);
      renderHorizontalMasterBoard('wait-master-grid', new Set(arr), latest);
    }

    function renderPlayroomScreen(room) {
      showOnlyScreen('playroom');
      currentGameCode = room.game_code || '--';
      currentDerash = Number(room.derash || 0);
      const arr = Array.isArray(room.called_numbers) ? room.called_numbers.map(Number) : [];
      const latest = arr.length > 0 ? arr[arr.length - 1] : null;
      calledNumbers = arr;

      updateHudMenu(room);
      document.getElementById('play-game-code').textContent = currentGameCode;
      document.getElementById('play-derash').textContent = currentDerash.toFixed(0);
      document.getElementById('play-calls').textContent = `${arr.length}/75`;
      document.getElementById('play-cartelas-count').textContent = `${Math.max(1, activePlayCartelas.length)}`;
      document.getElementById('play-featured-letter').textContent = latest !== null ? getBallLetter(latest) : '--';
      document.getElementById('play-featured-num').textContent = latest !== null ? latest : '--';

      if (latest !== null && latest !== lastAnnouncedNumber) {
        lastAnnouncedNumber = latest;
        announceBall(getBallLetter(latest), latest);
      }

      renderRecentBalls('play-recent-balls', arr);
      renderHorizontalMasterBoard('play-master-grid', new Set(arr), latest);

      const calledSet = new Set(calledNumbers);
      activePlayCartelas.forEach(item => {
        item.board.forEach((rawNum, idx) => {
          if (idx === 12) {
            item.marked[idx] = true;
            return;
          }
          const num = Number(rawNum);
          if (!calledSet.has(num)) {
            item.marked[idx] = false;
          } else if (autoMode) {
            item.marked[idx] = true;
          }
        });
      });

      renderAllPlayroomCartelas();
    }

    function startRoomPolling(roomId) {
      stopRoomPolling();
      currentRoomId = roomId;

      const tick = () => {
        if (!currentRoomId) return;
        fetch(`api.php?action=get_room_state&room_id=${encodeURIComponent(currentRoomId)}&stake=${encodeURIComponent(selectedStake)}&_t=${Date.now()}`, {
          cache: 'no-store'
        })
          .then(r => r.json())
          .then(data => {
            if (!data.success || !data.room) return;
            const room = data.room;
            if (room.status === 'finished') {
              stopRoomPolling();
              currentRoomId = null;
              openWinnerModal(room.room_id, room.winners || [], room);
              return;
            }
            if (room.status === 'waiting') {
              showOnlyScreen('lobby');
              updateHudMenu(room);
              const secs = Math.max(0, Number(room.lobby_seconds_left || 0));
              document.getElementById('lobby-timer').textContent = `${secs}s`;
              updateCountdownRing('lobby-countdown-ring', secs, 15);
              document.getElementById('lobby-prize-pool').textContent = `${Number(room.derash || 0).toFixed(2)} ETB`;
              document.getElementById('lobby-player-count').textContent = `Players Joined: ${room.players_count || 1}`;
              renderMiniCartelaPreviews('lobby-cartelas-preview', selectedCartelaNumbers);
            } else if (room.status === 'active') {
              if (activePlayCartelas.length === 0) {
                initActivePlayCartelas(selectedCartelaNumbers);
                lastAnnouncedNumber = null;
              }
              renderPlayroomScreen(room);
            }
          })
          .catch(() => {});
      };

      tick();
      roomPollInterval = setInterval(tick, 1500);
    }

    function pollSetupRoomStatus() {
      if (currentRoomId) return;
      const gameSec = document.getElementById('screen-game');
      if (!gameSec || gameSec.classList.contains('d-none')) return;

      fetch(`api.php?action=get_room_state&stake=${encodeURIComponent(selectedStake)}&_t=${Date.now()}`, {
        cache: 'no-store'
      })
        .then(r => r.json())
        .then(data => {
          if (!data.success) return;
          if (data.room && data.room.status === 'waiting') {
            document.getElementById('setup-prize-pool').textContent = `Derash: ${Number(data.room.derash || 0).toFixed(2)} ETB`;
            takenCartelas = Array.isArray(data.room.taken_cartelas) ? data.room.taken_cartelas : [];
            selectedCartelaNumbers = selectedCartelaNumbers.filter(n => !takenCartelas.includes(n));
            buildCartelaPickerGrid();
          } else {
            document.getElementById('setup-prize-pool').textContent = 'Derash: 0.00 ETB';
            takenCartelas = [];
            buildCartelaPickerGrid();
          }
        })
        .catch(() => {});
    }

    function startWaitForActiveGame(room, noticeMsg = '') {
      if (!room || !room.room_id || room.status === 'finished') {
        leaveToSetup();
        return;
      }
      currentRoomId = room.room_id;
      renderWaitActiveScreen(room, noticeMsg || 'Please wait until this game ends; you will start in the next round.');
      stopRoomPolling();
      roomPollInterval = setInterval(() => {
        if (!currentRoomId) return;
        fetch(`api.php?action=get_room_state&room_id=${encodeURIComponent(room.room_id)}&stake=${encodeURIComponent(selectedStake)}&_t=${Date.now()}`, {
          cache: 'no-store'
        })
          .then(r => r.json())
          .then(data => {
            if (!data.success || !data.room) {
              leaveToSetup();
              return;
            }
            if (data.room.status === 'active') {
              renderWaitActiveScreen(data.room, noticeMsg || 'Please wait until this game ends; you will start in the next round.');
            } else if (data.room.status === 'finished' || data.room.status === 'waiting') {
              leaveToSetup();
            }
          })
          .catch(() => {});
      }, 1500);
    }

    function joinSelectedTable() {
      if (isJoiningTable) return;
      applyDetectedIdentity();

      if (!telegramId) {
        alert('Still loading your Telegram ID. Please wait a second and try again.');
        return;
      }

      if (selectedCartelaNumbers.length === 0) {
        alert('Please select at least 1 cartela before playing.');
        return;
      }

      const playBtn = document.getElementById('play-btn');
      isJoiningTable = true;
      if (playBtn) playBtn.disabled = true;

      const tgUsername = (user && user.username) ? user.username : '';
      const formData = new FormData();
      formData.append('action', 'join_room');
      formData.append('telegram_id', telegramId);
      formData.append('first_name', playerName);
      formData.append('username', tgUsername);
      formData.append('stake', selectedStake);
      formData.append('cartela_numbers', selectedCartelaNumbers.join(','));
      if (referrerId) formData.append('referrer_id', referrerId);

      fetch('api.php', { method: 'POST', body: formData, cache: 'no-store' })
        .then(async (r) => {
          const text = await r.text();
          let data = null;
          try {
            data = JSON.parse(text);
          } catch (_) {
            throw new Error(`Server returned non-JSON (HTTP ${r.status}): ${text.slice(0, 120)}`);
          }
          if (!r.ok && (!data || !data.error)) {
            throw new Error(`HTTP ${r.status} while joining table.`);
          }
          return data;
        })
        .then(data => {
          if (data.already_started && data.room) {
            startWaitForActiveGame(data.room, data.error || 'Please wait until this game ends; you will start in the next round.');
            return;
          }
          if (!data.success) {
            const errMsg = data.error || 'Could not join table.';
            if (errMsg.toLowerCase().includes('balance') || errMsg.toLowerCase().includes('insufficient')) {
              syncBalance();
              alert(errMsg);
              toggleDepositBox(true);
            } else {
              alert(errMsg);
            }
            pollSetupRoomStatus();
            return;
          }

          lastJoinedCartelas = [...selectedCartelaNumbers];
          if (data.new_balance !== undefined) updateBalanceUI(data.new_balance);
          initActivePlayCartelas(selectedCartelaNumbers);
          lastAnnouncedNumber = null;
          winnerModalShownForRoom = null;
          startRoomPolling(data.room_id);
        })
        .catch(err => {
          alert(err && err.message ? err.message : 'Network error while joining table.');
        })
        .finally(() => {
          isJoiningTable = false;
          if (playBtn) playBtn.disabled = false;
        });
    }

    function requestWithdrawal() {
      applyDetectedIdentity();
      if (!telegramId) {
        alert('Still loading your Telegram ID. Please wait a second and try again.');
        return;
      }
      const amount = prompt(`Enter amount to withdraw (Available: ${balance.toFixed(2)} ETB):`, '50');
      if (!amount) return;
      const amtNum = parseFloat(amount);
      if (isNaN(amtNum) || amtNum <= 0 || amtNum > balance) { alert('Invalid amount or insufficient balance.'); return; }
      const rawMethod = prompt('Choose payout method (Telebirr or CBE):', 'Telebirr');
      if (!rawMethod) return;
      const method = rawMethod.toLowerCase().includes('cbe') ? 'CBE' : 'Telebirr';
      const account = prompt(`Enter your ${method} Phone/Account number:`, '');
      if (!account || !account.trim()) return;

      const formData = new FormData();
      formData.append('action', 'request_withdrawal');
      formData.append('telegram_id', telegramId);
      formData.append('amount', amtNum);
      formData.append('method', method);
      formData.append('account', account.trim());

      fetch('api.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
          if (data.success) {
            updateBalanceUI(data.new_balance);
            alert(data.message || 'Withdrawal requested!');
          } else {
            alert(data.error || 'Withdrawal failed.');
          }
        })
        .catch(err => alert('Network error: ' + err.message));
    }

    function shareInviteLink() {
      applyDetectedIdentity();
      const refPart = telegramId ? `?start=ref_${encodeURIComponent(telegramId)}` : '';
      const link = `https://t.me/SmartBingoHub_bot${refPart}`;
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(link).then(() => alert(`Invite link copied!\n\n${link}`)).catch(() => prompt('Copy link:', link));
      } else {
        prompt('Copy link:', link);
      }
    }

    applyDetectedIdentity();
    const activeTg = getWebApp();
    if (activeTg && typeof activeTg.onEvent === 'function') {
      activeTg.onEvent('viewportChanged', applyDetectedIdentity);
      activeTg.onEvent('themeChanged', applyDetectedIdentity);
    }
    setTimeout(applyDetectedIdentity, 350);
    setTimeout(applyDetectedIdentity, 1000);
    setInterval(syncBalance, 5000);
    window.addEventListener('focus', () => {
      applyDetectedIdentity();
      syncBalance();
    });

    buildCartelaPickerGrid();
    syncBalance();
    pollSetupRoomStatus();
  </script>
</body>
</html>
