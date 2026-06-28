<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<title>Dining Forge | Nairobi's Finest · Est. 2026</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Bodoni+Moda:ital,opsz,wght@0,6..96,400;0,6..96,700;0,6..96,900;1,6..96,400;1,6..96,700&family=DM+Sans:ital,wght@0,200;0,300;0,400;1,200&family=Libre+Baskerville:ital,wght@0,400;0,700;1,400&display=swap" rel="stylesheet">
<style>
/* ═══════════════════════════════════════
   ROOT & RESET
═══════════════════════════════════════ */
:root {
  --g: #B8882E;
  --gl: #D4A84B;
  --gll: #F2D179;
  --gd: #8B6420;
  --c: #080706;
  --c1: #100F0D;
  --c2: #181614;
  --c3: #221F1B;
  --c4: #2D2924;
  --sm: #8A7F6E;
  --sf: #C4B9A3;
  --cr: #F5ECD8;
  --wh: #FEFCF8;
  --ease: cubic-bezier(0.16, 1, 0.3, 1);
  --ease2: cubic-bezier(0.87, 0, 0.13, 1);
}
*, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
html { scroll-behavior: auto; font-size: 16px; }
body {
  font-family: 'DM Sans', sans-serif;
  background: var(--c);
  color: var(--cr);
  overflow-x: hidden;
  cursor: none;
}
::selection { background: var(--g); color: var(--c); }
::-webkit-scrollbar { width: 2px; }
::-webkit-scrollbar-track { background: var(--c); }
::-webkit-scrollbar-thumb { background: var(--g); }

/* ═══════════════════════════════════════
   CURSOR
═══════════════════════════════════════ */
#cur {
  position: fixed; z-index: 9999;
  pointer-events: none; mix-blend-mode: exclusion;
}
#cd {
  width: 12px; height: 12px;
  background: var(--gll);
  border-radius: 50%;
  position: fixed;
  transform: translate(-50%,-50%);
  transition: transform .08s, width .3s var(--ease), height .3s var(--ease);
}
#cr {
  width: 48px; height: 48px;
  border: 1px solid rgba(212,168,75,.6);
  border-radius: 50%;
  position: fixed;
  transform: translate(-50%,-50%);
  transition: width .4s var(--ease), height .4s var(--ease), border-color .3s, background .3s;
}
#cr.mag { width: 80px; height: 80px; background: rgba(184,136,46,.12); border-color: var(--g); }
#cr.txt { width: 90px; height: 90px; }
#cr-label {
  position: fixed; transform: translate(-50%,-50%);
  font-size: .5rem; letter-spacing: .2em; text-transform: uppercase;
  color: var(--gll); opacity: 0; transition: opacity .3s;
  pointer-events: none; font-family: 'DM Sans', sans-serif; font-weight: 300;
  white-space: nowrap;
}
#cr-label.show { opacity: 1; }

/* ═══════════════════════════════════════
   LOADER — fire canvas + wordmark
═══════════════════════════════════════ */
#loader {
  position: fixed; inset: 0; z-index: 9000;
  background: var(--c);
  display: flex; flex-direction: column;
  align-items: center; justify-content: center;
  gap: 0;
  transition: opacity 1s var(--ease), visibility 1s;
}
#loader.out { opacity: 0; visibility: hidden; }
#fireCanvas {
  position: absolute; inset: 0;
  width: 100%; height: 100%;
  opacity: .7;
}
.loader-inner {
  position: relative; z-index: 1;
  text-align: center;
}
.loader-pre {
  font-family: 'DM Sans', sans-serif;
  font-size: .6rem; letter-spacing: .5em;
  text-transform: uppercase; color: var(--g);
  opacity: 0; animation: fadeIn .8s var(--ease) .3s forwards;
  margin-bottom: 1.2rem;
}
.loader-title {
  font-family: 'Bodoni Moda', serif;
  font-size: clamp(3.5rem, 10vw, 8rem);
  font-weight: 900; letter-spacing: -.01em;
  line-height: 1; color: var(--wh);
  overflow: hidden;
}
.loader-title .line {
  display: block; overflow: hidden;
}
.loader-title .word {
  display: inline-block;
  transform: translateY(110%);
  animation: slideUp 1s var(--ease) forwards;
}
.loader-title .line:nth-child(2) .word { animation-delay: .15s; }
.loader-bar {
  width: 0; height: 1px;
  background: linear-gradient(90deg, transparent, var(--g), var(--gl), transparent);
  margin: 2rem auto 1.5rem;
  animation: barGrow 2s var(--ease) .5s forwards;
}
.loader-pct {
  font-size: .6rem; letter-spacing: .3em;
  text-transform: uppercase; color: var(--sm);
  opacity: 0; animation: fadeIn .5s var(--ease) .8s forwards;
}

@keyframes slideUp { to { transform: translateY(0); } }
@keyframes fadeIn { to { opacity: 1; } }
@keyframes barGrow { to { width: 280px; } }

/* ═══════════════════════════════════════
   NAV
═══════════════════════════════════════ */
nav {
  position: fixed; top: 0; left: 0; right: 0; z-index: 800;
  padding: 2rem 5%;
  display: flex; align-items: center; justify-content: space-between;
  transition: padding .6s var(--ease), background .6s;
}
nav.stuck {
  padding: 1.1rem 5%;
  background: rgba(8,7,6,.88);
  backdrop-filter: blur(30px) saturate(1.5);
  border-bottom: 1px solid rgba(184,136,46,.1);
}
.brand {
  font-family: 'Bodoni Moda', serif;
  font-size: 1.5rem; font-weight: 900;
  letter-spacing: .12em; text-transform: uppercase;
  color: var(--cr); text-decoration: none;
  position: relative; display: inline-block;
}
.brand-sub {
  display: block; font-family: 'DM Sans', sans-serif;
  font-size: .48rem; letter-spacing: .45em;
  color: var(--g); font-weight: 300;
  text-transform: uppercase; margin-top: -2px;
  text-align: center;
}
.nav-center {
  display: flex; align-items: center; gap: 3rem;
  list-style: none;
  position: absolute; left: 50%; transform: translateX(-50%);
}
.nav-center a {
  font-size: .62rem; letter-spacing: .22em;
  text-transform: uppercase; color: var(--sm);
  text-decoration: none; font-weight: 300;
  transition: color .3s;
  position: relative;
}
.nav-center a::before {
  content: attr(data-text);
  position: absolute; top: 0; left: 0;
  color: var(--g); clip-path: inset(0 100% 0 0);
  transition: clip-path .4s var(--ease);
  white-space: nowrap;
}
.nav-center a:hover::before { clip-path: inset(0 0% 0 0); }
.nav-right { display: flex; align-items: center; gap: 1.5rem; }
.btn-nav {
  font-size: .6rem; letter-spacing: .2em;
  text-transform: uppercase; font-weight: 400;
  color: var(--cr); text-decoration: none;
  padding: .7rem 1.8rem;
  border: 1px solid rgba(184,136,46,.4);
  position: relative; overflow: hidden;
  transition: color .4s, border-color .4s;
}
.btn-nav::before {
  content: '';
  position: absolute; inset: 0;
  background: var(--g);
  transform: translateY(100%);
  transition: transform .4s var(--ease);
}
.btn-nav:hover { color: var(--c); border-color: var(--g); }
.btn-nav:hover::before { transform: translateY(0); }
.btn-nav span { position: relative; z-index: 1; }

/* ═══════════════════════════════════════
   HERO — full theatrical
═══════════════════════════════════════ */
.hero {
  height: 100svh; min-height: 750px;
  position: relative; overflow: hidden;
  display: flex; align-items: center;
}
.hero-media {
  position: absolute; inset: 0;
}
.hero-media img {
  width: 100%; height: 110%;
  object-fit: cover;
  filter: brightness(.3) saturate(.5) contrast(1.1);
  transform: scale(1.08);
  animation: heroZoom 18s ease-in-out infinite alternate;
}
@keyframes heroZoom { to { transform: scale(1) translateY(-3%); } }
/* Filmic grain */
.hero-grain {
  position: absolute; inset: 0; z-index: 1;
  opacity: .045;
  background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='300' height='300'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='.85' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E");
  animation: grainShift 1.2s steps(2) infinite;
}
@keyframes grainShift {
  0% { transform: translate(0,0); }
  25% { transform: translate(-2px, 1px); }
  50% { transform: translate(1px,-2px); }
  75% { transform: translate(-1px, 2px); }
  100% { transform: translate(2px,-1px); }
}
/* Radial vignette */
.hero-vig {
  position: absolute; inset: 0; z-index: 2;
  background: radial-gradient(ellipse 90% 90% at 30% 50%,
    rgba(8,7,6,.1) 0%, rgba(8,7,6,.55) 60%, rgba(8,7,6,.92) 100%);
}
/* Bottom gradient */
.hero-fade {
  position: absolute; bottom: 0; left: 0; right: 0; z-index: 3;
  height: 35%;
  background: linear-gradient(to top, var(--c), transparent);
}
/* Side accent line */
.hero-line {
  position: absolute; left: 5%; top: 20%; bottom: 20%; z-index: 4;
  width: 1px;
  background: linear-gradient(to bottom, transparent, var(--g), transparent);
  opacity: .5;
}
.hero-content {
  position: relative; z-index: 5;
  padding: 0 5%; padding-left: calc(5% + 3rem);
  max-width: 900px;
  opacity: 0;
  animation: heroIn 1.2s var(--ease) 2.8s forwards;
}
@keyframes heroIn { to { opacity: 1; } }
.hero-kicker {
  display: inline-flex; align-items: center; gap: 1.2rem;
  font-size: .58rem; letter-spacing: .45em;
  text-transform: uppercase; color: var(--g);
  margin-bottom: 2.5rem;
}
.hero-kicker::before {
  content: ''; display: block;
  width: 50px; height: 1px; background: var(--g);
}
.hero-h1 {
  font-family: 'Bodoni Moda', serif;
  font-weight: 900;
  line-height: .88;
  letter-spacing: -.03em;
  overflow: hidden;
}
.hero-h1 .hline {
  display: block; overflow: hidden;
}
.hero-h1 .hword {
  display: inline-block;
  font-size: clamp(5rem, 13vw, 12rem);
  background: linear-gradient(175deg, var(--wh) 0%, var(--sf) 60%, var(--g) 100%);
  -webkit-background-clip: text; background-clip: text; color: transparent;
  transform: translateY(105%);
  animation: hWordIn 1s var(--ease) forwards;
}
.hero-h1 .hline:nth-child(1) .hword { animation-delay: 3s; }
.hero-h1 .hline:nth-child(2) .hword {
  font-style: italic; font-weight: 700;
  font-size: clamp(4rem, 11vw, 10rem);
  animation-delay: 3.12s;
  background: linear-gradient(135deg, var(--gl), var(--gll));
  -webkit-background-clip: text; background-clip: text;
}
@keyframes hWordIn { to { transform: translateY(0); } }
.hero-sub {
  font-family: 'Libre Baskerville', serif;
  font-style: italic; font-size: clamp(1rem, 2vw, 1.4rem);
  color: var(--sm); font-weight: 400;
  margin: 2.5rem 0 3.5rem;
  opacity: 0; animation: fadeIn .8s var(--ease) 3.4s forwards;
  max-width: 480px; line-height: 1.7;
}
.hero-btns {
  display: flex; gap: 1.5rem; align-items: center; flex-wrap: wrap;
  opacity: 0; animation: fadeIn .8s var(--ease) 3.6s forwards;
}
.btn-fire {
  position: relative; overflow: hidden;
  padding: 1.2rem 3.5rem;
  background: var(--g);
  color: var(--c); border: none; cursor: none;
  font-family: 'DM Sans', sans-serif;
  font-size: .65rem; letter-spacing: .25em;
  text-transform: uppercase; font-weight: 400;
  text-decoration: none; display: inline-block;
  clip-path: polygon(0 0, calc(100% - 12px) 0, 100% 12px, 100% 100%, 12px 100%, 0 calc(100% - 12px));
  transition: background .3s;
}
.btn-fire::before {
  content: '';
  position: absolute; inset: 0;
  background: linear-gradient(135deg, var(--gll), var(--g));
  opacity: 0; transition: opacity .4s;
}
.btn-fire:hover::before { opacity: 1; }
.btn-fire span { position: relative; z-index: 1; }
.btn-ghost {
  font-size: .62rem; letter-spacing: .22em;
  text-transform: uppercase; color: var(--sf);
  text-decoration: none; display: inline-flex;
  align-items: center; gap: .8rem;
  transition: color .3s; cursor: none;
}
.btn-ghost::after {
  content: ''; display: block;
  width: 30px; height: 1px; background: currentColor;
  transition: width .4s var(--ease);
}
.btn-ghost:hover { color: var(--gll); }
.btn-ghost:hover::after { width: 60px; }
/* Scroll cue */
.hero-scroll {
  position: absolute; right: 4%; bottom: 3rem; z-index: 5;
  display: flex; flex-direction: column; align-items: center; gap: .8rem;
  opacity: 0; animation: fadeIn 1s var(--ease) 4s forwards;
}
.scroll-badge {
  writing-mode: vertical-rl; text-orientation: mixed;
  font-size: .52rem; letter-spacing: .35em;
  text-transform: uppercase; color: var(--sm);
}
.scroll-track {
  width: 1px; height: 70px;
  background: var(--c3); position: relative; overflow: hidden;
}
.scroll-runner {
  position: absolute; top: -100%; left: 0;
  width: 100%; height: 100%;
  background: linear-gradient(to bottom, transparent, var(--g));
  animation: runScroll 2s ease-in-out infinite;
}
@keyframes runScroll { to { top: 100%; } }

/* Count ticker bottom-left */
.hero-counter {
  position: absolute; left: 5%; bottom: 3rem; z-index: 5;
  opacity: 0; animation: fadeIn 1s var(--ease) 4s forwards;
  display: flex; gap: 3rem;
}
.hctr-item { }
.hctr-num {
  font-family: 'Bodoni Moda', serif;
  font-size: 2rem; font-weight: 900; color: var(--g);
  display: block; line-height: 1;
}
.hctr-lbl {
  font-size: .52rem; letter-spacing: .22em;
  text-transform: uppercase; color: var(--sm);
  display: block; margin-top: .3rem;
}

/* ═══════════════════════════════════════
   MARQUEE
═══════════════════════════════════════ */
.mq {
  height: 52px; overflow: hidden;
  background: var(--g);
  display: flex; align-items: center;
  position: relative;
}
.mq-track {
  display: flex; gap: 0;
  animation: mq 35s linear infinite;
  width: max-content;
  white-space: nowrap;
}
.mq-track:hover { animation-play-state: paused; }
.mq-item {
  display: inline-flex; align-items: center; gap: 2rem;
  padding: 0 2.5rem;
  font-size: .6rem; letter-spacing: .3em;
  text-transform: uppercase; font-weight: 400;
  color: var(--c1);
}
.mq-dot { width: 4px; height: 4px; border-radius: 50%; background: var(--c3); }
@keyframes mq { to { transform: translateX(-50%); } }

/* ═══════════════════════════════════════
   SECTION BASE
═══════════════════════════════════════ */
.s { padding: clamp(6rem,14vw,12rem) 5%; }
.s-label {
  display: inline-flex; align-items: center; gap: 1rem;
  font-size: .58rem; letter-spacing: .4em;
  text-transform: uppercase; color: var(--g);
  margin-bottom: 1.5rem;
}
.s-label::before { content: ''; display: block; width: 28px; height: 1px; background: currentColor; }
.s-h {
  font-family: 'Bodoni Moda', serif;
  font-size: clamp(2.5rem,5.5vw,5rem);
  font-weight: 900; line-height: .95;
  letter-spacing: -.025em; color: var(--cr);
}
.s-h em { font-style: italic; color: var(--g); font-weight: 700; }
.s-body {
  font-size: clamp(.88rem,1.2vw,1rem);
  line-height: 1.9; color: var(--sm);
  font-weight: 200; max-width: 520px;
}

/* ═══════════════════════════════════════
   SPLIT INTRO — text reveal
═══════════════════════════════════════ */
.split-section {
  background: var(--c1);
  padding: clamp(5rem,12vw,10rem) 5%;
  overflow: hidden; position: relative;
}
.split-section::before {
  content: 'FORGE';
  position: absolute; right: -3%; top: 50%; transform: translateY(-50%);
  font-family: 'Bodoni Moda', serif;
  font-size: clamp(10rem,22vw,22rem); font-weight: 900;
  color: rgba(184,136,46,.03); pointer-events: none;
  letter-spacing: -.06em; line-height: 1;
}
.split-inner {
  display: grid; grid-template-columns: 1fr 1.5fr;
  gap: 8rem; align-items: center;
  max-width: 1400px; margin: 0 auto;
}
.split-left { }
.split-right { }
.big-quote {
  font-family: 'Bodoni Moda', serif;
  font-size: clamp(1.6rem,3vw,2.8rem);
  font-weight: 400; font-style: italic;
  line-height: 1.35; color: var(--cr);
  position: relative; padding-left: 2.5rem;
}
.big-quote::before {
  content: '"';
  position: absolute; left: 0; top: -.3em;
  font-size: 4em; color: var(--g);
  font-family: 'Bodoni Moda', serif;
  line-height: 1; opacity: .5;
}
.split-body {
  font-family: 'Libre Baskerville', serif;
  font-size: clamp(1rem,1.5vw,1.25rem);
  font-style: italic; font-weight: 400;
  line-height: 1.9; color: var(--sm);
  margin-top: 2.5rem;
}
.split-stats {
  display: grid; grid-template-columns: repeat(3,1fr);
  gap: 2px; margin-top: 3.5rem;
}
.stat-box {
  background: var(--c2); padding: 2rem 1.5rem;
  border-top: 2px solid var(--g);
  position: relative; overflow: hidden;
  transition: background .4s;
}
.stat-box:hover { background: var(--c3); }
.stat-box::after {
  content: '';
  position: absolute; bottom: 0; left: 0; right: 0; height: 0;
  background: rgba(184,136,46,.06);
  transition: height .4s var(--ease);
}
.stat-box:hover::after { height: 100%; }
.stat-n {
  font-family: 'Bodoni Moda', serif;
  font-size: 3rem; font-weight: 900; color: var(--g);
  display: block; line-height: 1;
}
.stat-u { font-size: 1.2rem; }
.stat-l {
  font-size: .58rem; letter-spacing: .22em;
  text-transform: uppercase; color: var(--sm);
  display: block; margin-top: .6rem;
}

/* ═══════════════════════════════════════
   HORIZONTAL SCROLL — MENU
═══════════════════════════════════════ */
.horiz-wrap {
  background: var(--c);
  padding-top: clamp(4rem,10vw,8rem);
}
.horiz-head {
  padding: 0 5% 3rem;
  max-width: 1400px; margin: 0 auto;
  display: flex; align-items: flex-end; justify-content: space-between;
  flex-wrap: wrap; gap: 2rem;
}
.horiz-scroll-area {
  overflow-x: auto; overflow-y: hidden;
  scrollbar-width: none; -ms-overflow-style: none;
  padding: 0 5% 5rem;
  cursor: grab;
}
.horiz-scroll-area::-webkit-scrollbar { display: none; }
.horiz-scroll-area:active { cursor: grabbing; }
.horiz-track {
  display: flex; gap: 1.5rem;
  width: max-content;
}
.menu-card {
  width: 340px; flex-shrink: 0;
  position: relative; overflow: hidden;
  border-radius: 1px;
  background: var(--c2);
  border: 1px solid rgba(184,136,46,.1);
  cursor: none;
  transition: border-color .4s, transform .5s var(--ease);
}
.menu-card:hover { border-color: rgba(184,136,46,.5); transform: translateY(-12px); }
.menu-card-img {
  height: 420px; overflow: hidden; position: relative;
}
.menu-card-img img {
  width: 100%; height: 100%; object-fit: cover;
  filter: brightness(.7) saturate(.65);
  transition: transform .8s var(--ease), filter .6s;
}
.menu-card:hover .menu-card-img img {
  transform: scale(1.08);
  filter: brightness(.85) saturate(1);
}
.menu-card-cat {
  position: absolute; top: 1.5rem; left: 1.5rem;
  font-size: .5rem; letter-spacing: .3em; text-transform: uppercase;
  background: var(--g); color: var(--c);
  padding: .35rem .9rem; font-weight: 400;
}
.menu-card-body { padding: 1.8rem 2rem 2rem; }
.menu-card-name {
  font-family: 'Bodoni Moda', serif;
  font-size: 1.6rem; font-weight: 700; color: var(--cr);
  line-height: 1.15; margin-bottom: .5rem;
}
.menu-card-desc {
  font-size: .82rem; line-height: 1.8;
  color: var(--sm); font-weight: 200;
  margin-bottom: 1.5rem;
}
.menu-card-footer {
  display: flex; align-items: center; justify-content: space-between;
  border-top: 1px solid rgba(184,136,46,.12);
  padding-top: 1.2rem;
}
.menu-price {
  font-family: 'Bodoni Moda', serif;
  font-size: 1.3rem; font-weight: 700; color: var(--g);
}
.menu-btn {
  font-size: .55rem; letter-spacing: .22em;
  text-transform: uppercase; color: var(--sm);
  border: 1px solid rgba(184,136,46,.3);
  padding: .5rem 1.2rem; background: none;
  cursor: none; transition: all .3s; color: var(--cr);
}
.menu-card:hover .menu-btn { background: var(--g); border-color: var(--g); color: var(--c); }

/* ═══════════════════════════════════════
   CHEF SPOTLIGHT
═══════════════════════════════════════ */
.chef-section {
  background: var(--c1);
  padding: clamp(5rem,12vw,10rem) 5%;
  position: relative; overflow: hidden;
}
.chef-grid {
  display: grid; grid-template-columns: 1.2fr 1fr;
  gap: 6rem; align-items: center;
  max-width: 1400px; margin: 0 auto;
}
.chef-img-wrap {
  position: relative;
}
.chef-img-frame {
  position: relative;
  padding: 2rem;
}
.chef-img-frame::before {
  content: '';
  position: absolute; top: 0; right: 0;
  width: 70%; height: 70%;
  border-top: 1px solid rgba(184,136,46,.3);
  border-right: 1px solid rgba(184,136,46,.3);
}
.chef-img-frame::after {
  content: '';
  position: absolute; bottom: 0; left: 0;
  width: 60%; height: 60%;
  border-bottom: 1px solid rgba(184,136,46,.3);
  border-left: 1px solid rgba(184,136,46,.3);
}
.chef-img-frame img {
  width: 100%; aspect-ratio: 4/5;
  object-fit: cover;
  filter: brightness(.75) saturate(.6) contrast(1.1);
  transition: filter .6s;
  display: block;
}
.chef-img-frame:hover img { filter: brightness(.9) saturate(.9); }
.chef-badge {
  position: absolute; bottom: 1.5rem; right: 1.5rem;
  background: var(--c1); border: 1px solid rgba(184,136,46,.25);
  padding: 1.5rem; text-align: center;
  min-width: 130px;
}
.chef-badge-num {
  font-family: 'Bodoni Moda', serif;
  font-size: 2.5rem; font-weight: 900; color: var(--g); display: block; line-height: 1;
}
.chef-badge-lbl {
  font-size: .5rem; letter-spacing: .25em;
  text-transform: uppercase; color: var(--sm);
  display: block; margin-top: .4rem;
}
.chef-name {
  font-family: 'Bodoni Moda', serif;
  font-size: clamp(2rem,4vw,3.5rem); font-weight: 900;
  color: var(--cr); line-height: 1.05; margin: 1.5rem 0 1rem;
}
.chef-title {
  font-size: .6rem; letter-spacing: .3em;
  text-transform: uppercase; color: var(--g); margin-bottom: 2rem;
}
.chef-bio {
  font-family: 'Libre Baskerville', serif;
  font-style: italic; font-size: 1rem;
  line-height: 1.9; color: var(--sm); margin-bottom: 2.5rem;
}
.chef-awards {
  display: flex; flex-direction: column; gap: 1rem;
}
.award-item {
  display: flex; align-items: center; gap: 1.2rem;
  padding: .8rem 1.2rem;
  background: var(--c2); border-left: 2px solid var(--g);
}
.award-year {
  font-family: 'Bodoni Moda', serif;
  font-size: 1.1rem; font-weight: 700; color: var(--g); min-width: 50px;
}
.award-desc { font-size: .8rem; color: var(--sm); font-weight: 200; }

/* ═══════════════════════════════════════
   TASTING MENU — diagonal/asymmetric
═══════════════════════════════════════ */
.tasting-section {
  background: var(--c);
  padding: clamp(5rem,12vw,10rem) 5%;
  position: relative;
}
.tasting-section::before {
  content: '';
  position: absolute; top: 0; left: 0; right: 0; bottom: 0;
  background: repeating-linear-gradient(
    -45deg,
    transparent,
    transparent 80px,
    rgba(184,136,46,.015) 80px,
    rgba(184,136,46,.015) 81px
  );
  pointer-events: none;
}
.tasting-inner {
  max-width: 1400px; margin: 0 auto;
  display: grid; grid-template-columns: 1fr 1fr;
  gap: 8rem; align-items: start;
}
.tasting-course {
  counter-reset: course;
}
.course-item {
  counter-increment: course;
  display: grid; grid-template-columns: 3rem 1fr;
  gap: 1.5rem; align-items: start;
  padding: 1.8rem 0;
  border-bottom: 1px solid rgba(184,136,46,.08);
  transition: background .3s;
  position: relative;
}
.course-item::before {
  content: counter(course, decimal-leading-zero);
  font-family: 'Bodoni Moda', serif;
  font-size: .8rem; font-weight: 700;
  color: var(--g); display: block;
  padding-top: .15rem;
}
.course-name {
  font-family: 'Bodoni Moda', serif;
  font-size: 1.1rem; font-weight: 700; color: var(--cr);
  margin-bottom: .3rem;
}
.course-desc {
  font-size: .82rem; line-height: 1.7;
  color: var(--sm); font-weight: 200;
}
.course-pairing {
  display: inline-flex; align-items: center; gap: .5rem;
  font-size: .5rem; letter-spacing: .2em;
  text-transform: uppercase; color: var(--g);
  margin-top: .6rem; opacity: .8;
}
.course-pairing::before { content: '◆'; font-size: .35rem; }
.tasting-aside { position: sticky; top: 6rem; }
.tasting-img {
  width: 100%; aspect-ratio: 3/4;
  object-fit: cover;
  filter: brightness(.6) saturate(.55);
  transition: filter .6s;
}
.tasting-img:hover { filter: brightness(.8) saturate(.8); }
.tasting-price-tag {
  background: var(--c1); border: 1px solid rgba(184,136,46,.2);
  padding: 2rem; margin-top: 1.5px;
  display: flex; justify-content: space-between; align-items: center;
}
.tasting-price-lbl {
  font-size: .58rem; letter-spacing: .28em;
  text-transform: uppercase; color: var(--sm);
}
.tasting-price-num {
  font-family: 'Bodoni Moda', serif;
  font-size: 2rem; font-weight: 900; color: var(--g);
}

/* ═══════════════════════════════════════
   GALLERY — masonry mood
═══════════════════════════════════════ */
.gallery-section {
  background: var(--c1);
  padding: clamp(4rem,10vw,8rem) 5%;
}
.gallery-grid {
  display: grid;
  grid-template-columns: repeat(12, 1fr);
  grid-auto-rows: 80px;
  gap: 6px;
  max-width: 1400px; margin: 3rem auto 0;
}
.g-item {
  overflow: hidden; position: relative; cursor: none;
}
.g-item img {
  width: 100%; height: 100%; object-fit: cover;
  filter: brightness(.6) saturate(.5);
  transition: transform .8s var(--ease), filter .6s;
}
.g-item:hover img { transform: scale(1.08); filter: brightness(.85) saturate(.9); }
.g-item-1 { grid-column: span 5; grid-row: span 5; }
.g-item-2 { grid-column: span 4; grid-row: span 3; }
.g-item-3 { grid-column: span 3; grid-row: span 3; }
.g-item-4 { grid-column: span 4; grid-row: span 4; }
.g-item-5 { grid-column: span 4; grid-row: span 2; }
.g-item-6 { grid-column: span 3; grid-row: span 4; }
.g-item-7 { grid-column: span 5; grid-row: span 3; }
.g-cap {
  position: absolute; bottom: 0; left: 0; right: 0;
  padding: 1rem 1.2rem;
  background: linear-gradient(to top, rgba(8,7,6,.9), transparent);
  opacity: 0; transition: opacity .4s;
}
.g-item:hover .g-cap { opacity: 1; }
.g-cap-text {
  font-family: 'Bodoni Moda', serif;
  font-size: .85rem; font-style: italic; color: var(--cr);
}

/* ═══════════════════════════════════════
   TESTIMONIALS — editorial
═══════════════════════════════════════ */
.test-section {
  background: var(--c);
  padding: clamp(5rem,12vw,10rem) 5%;
  overflow: hidden;
}
.test-track-wrap {
  display: flex; flex-direction: column; gap: 1px;
  max-width: 1400px; margin: 4rem auto 0;
}
.test-item {
  display: grid; grid-template-columns: 80px 1fr auto;
  gap: 3rem; align-items: center;
  padding: 2.5rem 2rem;
  background: var(--c2);
  border-left: 3px solid transparent;
  transition: border-color .4s, background .4s, padding .3s;
}
.test-item:hover {
  border-left-color: var(--g);
  background: var(--c3);
  padding-left: 3.5rem;
}
.test-idx {
  font-family: 'Bodoni Moda', serif;
  font-size: 3rem; font-weight: 900;
  color: rgba(184,136,46,.15); text-align: center;
  line-height: 1;
}
.test-body {
  font-family: 'Libre Baskerville', serif;
  font-style: italic; font-size: 1rem;
  color: var(--sf); line-height: 1.8;
}
.test-author {
  text-align: right; min-width: 160px;
}
.test-author-name {
  font-size: .75rem; font-weight: 400;
  color: var(--cr); letter-spacing: .05em;
}
.test-author-meta { font-size: .62rem; color: var(--sm); margin-top: .3rem; }
.test-stars { color: var(--g); font-size: .7rem; margin-top: .4rem; }

/* ═══════════════════════════════════════
   RESERVATION — full bleed split
═══════════════════════════════════════ */
.res-section {
  display: grid; grid-template-columns: 1fr 1fr;
  min-height: 90vh;
  overflow: hidden;
}
.res-left {
  position: relative; overflow: hidden;
}
.res-left img {
  width: 100%; height: 100%; object-fit: cover;
  filter: brightness(.45) saturate(.5);
  transform: scale(1.04);
  transition: transform 8s ease-in-out;
}
.res-left:hover img { transform: scale(1); }
.res-left-overlay {
  position: absolute; inset: 0;
  background: linear-gradient(to right, transparent 40%, var(--c1) 100%);
}
.res-left-text {
  position: absolute; bottom: 4rem; left: 3rem; right: 3rem;
  z-index: 1;
}
.res-left-big {
  font-family: 'Bodoni Moda', serif;
  font-size: clamp(3rem,6vw,5.5rem); font-weight: 900;
  font-style: italic; color: var(--wh);
  line-height: .95; letter-spacing: -.03em;
}
.res-left-sub {
  font-size: .6rem; letter-spacing: .3em;
  text-transform: uppercase; color: var(--g); margin-top: 1rem;
}
.res-right {
  background: var(--c1);
  padding: clamp(3rem,6vw,6rem);
  display: flex; flex-direction: column; justify-content: center;
}
.res-right .s-label { margin-bottom: 1rem; }
.res-h {
  font-family: 'Bodoni Moda', serif;
  font-size: clamp(1.8rem,3.5vw,3rem); font-weight: 900;
  color: var(--cr); line-height: 1.05; margin-bottom: 2.5rem;
}
.f-row { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
.f-group { margin-bottom: 1.2rem; }
.f-label {
  display: block; font-size: .55rem; letter-spacing: .3em;
  text-transform: uppercase; color: var(--sm); margin-bottom: .6rem;
}
.f-input, .f-sel {
  width: 100%; padding: .95rem 1.1rem;
  background: var(--c2); border: 1px solid rgba(184,136,46,.12);
  color: var(--cr); font-family: 'DM Sans', sans-serif;
  font-size: .9rem; font-weight: 200; outline: none;
  border-radius: 0; transition: border-color .3s;
  -webkit-appearance: none; appearance: none;
}
.f-input:focus, .f-sel:focus { border-color: var(--g); }
.f-input::placeholder { color: var(--c4); }
.f-sel option { background: var(--c2); }
.f-note {
  width: 100%; padding: .95rem 1.1rem; height: 90px; resize: none;
  background: var(--c2); border: 1px solid rgba(184,136,46,.12);
  color: var(--cr); font-family: 'DM Sans', sans-serif;
  font-size: .88rem; font-weight: 200; outline: none;
  border-radius: 0; transition: border-color .3s;
}
.f-note:focus { border-color: var(--g); }
.f-note::placeholder { color: var(--c4); }
.f-submit {
  width: 100%; padding: 1.2rem;
  background: var(--g); color: var(--c);
  border: none; cursor: none; margin-top: 1rem;
  font-family: 'DM Sans', sans-serif;
  font-size: .65rem; letter-spacing: .3em;
  text-transform: uppercase; font-weight: 400;
  transition: background .3s;
  clip-path: polygon(0 0, calc(100% - 10px) 0, 100% 10px, 100% 100%, 10px 100%, 0 calc(100% - 10px));
}
.f-submit:hover { background: var(--gl); }

/* ═══════════════════════════════════════
   CONTACT INFO BAR
═══════════════════════════════════════ */
.info-bar {
  background: var(--c2);
  display: grid; grid-template-columns: repeat(4, 1fr);
  border-top: 1px solid rgba(184,136,46,.08);
}
.info-cell {
  padding: 3rem 2.5rem;
  border-right: 1px solid rgba(184,136,46,.08);
  transition: background .3s;
  position: relative; overflow: hidden;
}
.info-cell:last-child { border-right: none; }
.info-cell::before {
  content: '';
  position: absolute; top: 0; left: 0;
  width: 0; height: 2px; background: var(--g);
  transition: width .6s var(--ease);
}
.info-cell:hover::before { width: 100%; }
.info-cell:hover { background: var(--c3); }
.info-icon {
  font-size: 1.3rem; display: block; margin-bottom: 1rem;
  filter: sepia(1) saturate(2) brightness(.8);
}
.info-lbl {
  font-size: .55rem; letter-spacing: .3em;
  text-transform: uppercase; color: var(--g); margin-bottom: .6rem; display: block;
}
.info-val {
  font-family: 'Bodoni Moda', serif;
  font-size: 1rem; font-weight: 400; color: var(--cr);
  line-height: 1.5;
}
.info-sub { font-size: .78rem; color: var(--sm); margin-top: .3rem; font-weight: 200; }

/* ═══════════════════════════════════════
   FOOTER
═══════════════════════════════════════ */
footer {
  background: var(--c);
  padding: 6rem 5% 3rem;
  border-top: 1px solid rgba(184,136,46,.07);
}
.foot-grid {
  display: grid; grid-template-columns: 2.5fr 1fr 1fr 1fr;
  gap: 5rem; max-width: 1400px; margin: 0 auto;
}
.foot-brand {
  font-family: 'Bodoni Moda', serif;
  font-size: 2.5rem; font-weight: 900;
  letter-spacing: -.01em; color: var(--cr);
  text-transform: uppercase; display: block; margin-bottom: .5rem;
}
.foot-sub {
  font-size: .52rem; letter-spacing: .4em;
  text-transform: uppercase; color: var(--g); display: block; margin-bottom: 1.5rem;
}
.foot-copy {
  font-family: 'Libre Baskerville', serif;
  font-style: italic; font-size: .95rem;
  color: var(--sm); line-height: 1.8; margin-bottom: 2rem;
}
.foot-socials { display: flex; gap: .8rem; }
.foot-soc {
  width: 40px; height: 40px; display: flex; align-items: center; justify-content: center;
  border: 1px solid rgba(184,136,46,.15);
  font-size: .62rem; color: var(--sm); text-decoration: none;
  transition: all .3s; letter-spacing: .05em;
}
.foot-soc:hover { border-color: var(--g); color: var(--g); background: rgba(184,136,46,.07); }
.foot-col-title {
  font-size: .55rem; letter-spacing: .35em;
  text-transform: uppercase; color: var(--g); margin-bottom: 1.5rem; display: block;
}
.foot-links { list-style: none; display: flex; flex-direction: column; gap: .6rem; }
.foot-links a {
  font-size: .85rem; color: var(--sm); text-decoration: none;
  font-weight: 200; transition: color .3s; display: inline-block;
  position: relative;
}
.foot-links a::after {
  content: ''; position: absolute; bottom: -1px; left: 0;
  width: 0; height: 1px; background: var(--g);
  transition: width .3s var(--ease);
}
.foot-links a:hover { color: var(--cr); }
.foot-links a:hover::after { width: 100%; }
.foot-bottom {
  max-width: 1400px; margin: 4rem auto 0;
  padding-top: 2rem;
  border-top: 1px solid rgba(184,136,46,.06);
  display: flex; justify-content: space-between; align-items: center;
  flex-wrap: wrap; gap: 1rem;
  font-size: .62rem; color: var(--c4); letter-spacing: .08em;
}

/* ═══════════════════════════════════════
   MODAL
═══════════════════════════════════════ */
.modal-veil {
  position: fixed; inset: 0; z-index: 2000;
  background: rgba(8,7,6,.9); backdrop-filter: blur(16px);
  display: flex; align-items: center; justify-content: center;
  opacity: 0; visibility: hidden; padding: 1.5rem;
  transition: opacity .5s var(--ease), visibility .5s;
}
.modal-veil.on { opacity: 1; visibility: visible; }
.modal-box {
  background: var(--c1); border: 1px solid rgba(184,136,46,.2);
  max-width: 460px; width: 100%; padding: 3.5rem;
  position: relative;
  transform: translateY(40px) scale(.97);
  transition: transform .5s var(--ease);
}
.modal-veil.on .modal-box { transform: translateY(0) scale(1); }
.m-close {
  position: absolute; top: 1.5rem; right: 1.5rem;
  background: none; border: none; cursor: none;
  color: var(--sm); font-size: 1.2rem; transition: color .3s; line-height: 1;
}
.m-close:hover { color: var(--cr); }
.m-pre { font-size: .55rem; letter-spacing: .4em; text-transform: uppercase; color: var(--g); margin-bottom: .8rem; display: block; }
.m-h {
  font-family: 'Bodoni Moda', serif;
  font-size: 2rem; font-weight: 900; color: var(--cr); margin-bottom: 1rem; line-height: 1.1;
}
.m-p { font-size: .85rem; line-height: 1.8; color: var(--sm); font-weight: 200; margin-bottom: 2rem; }
.m-btns { display: grid; grid-template-columns: 1fr 1fr; gap: .8rem; }
.m-out {
  padding: 1rem; text-align: center; border: 1px solid rgba(184,136,46,.3);
  color: var(--cr); text-decoration: none; font-size: .62rem;
  letter-spacing: .2em; text-transform: uppercase; font-weight: 400;
  transition: border-color .3s, background .3s;
}
.m-out:hover { border-color: var(--g); background: rgba(184,136,46,.07); }
.m-fill {
  padding: 1rem; text-align: center; background: var(--g);
  color: var(--c); text-decoration: none; font-size: .62rem;
  letter-spacing: .2em; text-transform: uppercase; font-weight: 400;
  transition: background .3s;
  clip-path: polygon(0 0, calc(100% - 8px) 0, 100% 8px, 100% 100%, 8px 100%, 0 calc(100% - 8px));
}
.m-fill:hover { background: var(--gl); }
.m-divider { border: none; border-top: 1px solid rgba(184,136,46,.1); margin: 1.5rem 0; }
.m-tel { text-align: center; font-size: .8rem; color: var(--sm); }
.m-tel strong { color: var(--g); font-weight: 400; }

/* ═══════════════════════════════════════
   FLOAT RESERVE BUTTON
═══════════════════════════════════════ */
.fab {
  position: fixed; bottom: 2.5rem; right: 2.5rem; z-index: 600;
  background: var(--g); color: var(--c);
  border: none; cursor: none;
  padding: 1.1rem 2.2rem;
  font-family: 'DM Sans', sans-serif;
  font-size: .6rem; letter-spacing: .28em;
  text-transform: uppercase; font-weight: 400;
  clip-path: polygon(0 0, calc(100% - 10px) 0, 100% 10px, 100% 100%, 10px 100%, 0 calc(100% - 10px));
  box-shadow: 0 12px 50px rgba(184,136,46,.4);
  transition: background .3s, transform .3s var(--ease), box-shadow .3s;
  opacity: 0; animation: fadeIn .6s var(--ease) 3.5s forwards;
}
.fab:hover { background: var(--gl); transform: translateY(-4px); box-shadow: 0 20px 60px rgba(184,136,46,.5); }

/* ═══════════════════════════════════════
   REVEAL
═══════════════════════════════════════ */
.rv {
  opacity: 0;
  transform: translateY(50px);
  transition: opacity 1s var(--ease), transform 1s var(--ease);
}
.rv.in { opacity: 1; transform: none; }
.rv-l { transition-delay: .1s; }
.rv-2 { transition-delay: .2s; }
.rv-3 { transition-delay: .3s; }
.rv-4 { transition-delay: .4s; }
.rv-5 { transition-delay: .5s; }
/* Clip reveal */
.clip-rv {
  clip-path: inset(0 100% 0 0);
  transition: clip-path 1.2s var(--ease);
}
.clip-rv.in { clip-path: inset(0 0% 0 0); }

/* ═══════════════════════════════════════
   RESPONSIVE
═══════════════════════════════════════ */
@media (max-width: 1200px) {
  .split-inner { grid-template-columns: 1fr; gap: 3rem; }
  .chef-grid { grid-template-columns: 1fr; }
  .tasting-inner { grid-template-columns: 1fr; }
  .tasting-aside { position: static; }
  .foot-grid { grid-template-columns: 1fr 1fr; }
}
@media (max-width: 900px) {
  .nav-center, .nav-right { display: none; }
  .res-section { grid-template-columns: 1fr; }
  .res-left { display: none; }
  .info-bar { grid-template-columns: 1fr 1fr; }
  .split-stats { grid-template-columns: 1fr; }
  .g-item-1 { grid-column: span 12; }
  .g-item-2, .g-item-3 { grid-column: span 6; }
  .g-item-4, .g-item-5 { grid-column: span 6; }
  .g-item-6, .g-item-7 { grid-column: span 12; }
}
@media (max-width: 600px) {
  body { cursor: auto; }
  #cur { display: none; }
  .hero-counter { display: none; }
  .info-bar { grid-template-columns: 1fr; }
  .foot-grid { grid-template-columns: 1fr; }
  .test-item { grid-template-columns: 1fr; }
  .test-author { text-align: left; }
  .fab { bottom: 1.5rem; right: 1.5rem; padding: .9rem 1.8rem; }
  .gallery-grid { grid-template-columns: 1fr 1fr; grid-auto-rows: 180px; }
  .g-item-1, .g-item-2, .g-item-3, .g-item-4,
  .g-item-5, .g-item-6, .g-item-7 { grid-column: span 1; grid-row: span 1; }
}
</style>
</head>
<body>

<!-- CURSOR -->
<div id="cur">
  <div id="cd"></div>
  <div id="cr"></div>
  <div id="cr-label"></div>
</div>

<!-- LOADER -->
<div id="loader">
  <canvas id="fireCanvas"></canvas>
  <div class="loader-inner">
    <div class="loader-pre">Nairobi · Est. 2026 · Fine Dining</div>
    <div class="loader-title">
      <div class="line"><span class="word">Dining</span></div>
      <div class="line"><span class="word">Forge</span></div>
    </div>
    <div class="loader-bar"></div>
    <div class="loader-pct" id="loaderPct">Loading experience…</div>
  </div>
</div>

<!-- MODAL -->
<div class="modal-veil" id="modal" onclick="if(event.target===this)closeModal()">
  <div class="modal-box">
    <button class="m-close" onclick="closeModal()">✕</button>
    <span class="m-pre">Exclusive Access</span>
    <h2 class="m-h">Secure Your<br>Table</h2>
    <p class="m-p">Complete your reservation and access chef's table, private dining, and priority weekend seating through your Dining Forge account.</p>
    <div class="m-btns">
      <a href="login.php" class="m-out">Sign In</a>
      <a href="register.php" class="m-fill">Join the Forge</a>
    </div>
    <hr class="m-divider">
    <p class="m-tel">Concierge line: <strong>+254 715 883 594</strong> · Daily 12PM–11PM</p>
  </div>
</div>

<!-- FAB -->
<button class="fab" onclick="openModal()">✦ Reserve a Table</button>

<!-- NAV -->
<nav id="nav">
  <a href="#" class="brand">
    Dining Forge
    <span class="brand-sub">Nairobi · Est. 2026</span>
  </a>
  <ul class="nav-center">
    <li><a href="#philosophy" data-text="Philosophy">Philosophy</a></li>
    <li><a href="#menu" data-text="Menu">Menu</a></li>
    <li><a href="#chef" data-text="Chef">Chef</a></li>
    <li><a href="#tasting" data-text="Tasting">Tasting</a></li>
    <li><a href="#reserve" data-text="Reserve">Reserve</a></li>
  </ul>
  <div class="nav-right">
    <a href="login.php" class="btn-nav"><span>Sign In</span></a>
    <a href="register.php" class="btn-nav" style="background:var(--g);color:var(--c);border-color:var(--g)"><span>Join Us</span></a>
  </div>
</nav>

<!-- ─── HERO ─── -->
<section class="hero" id="home">
  <div class="hero-media">
    <img src="https://images.unsplash.com/photo-1414235077428-338989a2e8c0?w=1900&q=90" alt="">
  </div>
  <div class="hero-grain"></div>
  <div class="hero-vig"></div>
  <div class="hero-fade"></div>
  <div class="hero-line"></div>

  <div class="hero-content">
    <div class="hero-kicker">Est. 2026 &nbsp;·&nbsp; Westlands, Nairobi &nbsp;·&nbsp; Fine Dining</div>
    <h1 class="hero-h1">
      <span class="hline"><span class="hword">Dining</span></span>
      <span class="hline"><span class="hword">Forge</span></span>
    </h1>
    <p class="hero-sub">Where fire meets finesse — and every plate is a living, breathing work of art.</p>
    <div class="hero-btns">
      <button class="btn-fire" onclick="openModal()"><span>✦ Reserve Your Experience</span></button>
      <a href="#menu" class="btn-ghost">Discover the Menu</a>
    </div>
  </div>

  <div class="hero-counter">
    <div class="hctr-item">
      <span class="hctr-num" id="c1">0</span>
      <span class="hctr-lbl">Signature Courses</span>
    </div>
    <div class="hctr-item">
      <span class="hctr-num" id="c2">0<span>+</span></span>
      <span class="hctr-lbl">Wine Labels</span>
    </div>
    <div class="hctr-item">
      <span class="hctr-num" id="c3">0</span>
      <span class="hctr-lbl">Master Chefs</span>
    </div>
  </div>

  <div class="hero-scroll">
    <div class="scroll-track"><div class="scroll-runner"></div></div>
    <span class="scroll-badge">Scroll</span>
  </div>
</section>

<!-- MARQUEE -->
<div class="mq">
  <div class="mq-track">
    <span class="mq-item">Open Hearth Kitchen<span class="mq-dot"></span></span>
    <span class="mq-item">Ember-Grilled Wagyu A5<span class="mq-dot"></span></span>
    <span class="mq-item">150+ Curated Wines<span class="mq-dot"></span></span>
    <span class="mq-item">Chef's Table · 6 Seats<span class="mq-dot"></span></span>
    <span class="mq-item">Private Dining Rooms<span class="mq-dot"></span></span>
    <span class="mq-item">Michelin Recommended · 2026<span class="mq-dot"></span></span>
    <span class="mq-item">Nairobi's Finest Table<span class="mq-dot"></span></span>
    <span class="mq-item">Seasonal Tasting Menus<span class="mq-dot"></span></span>
    <span class="mq-item">Open Hearth Kitchen<span class="mq-dot"></span></span>
    <span class="mq-item">Ember-Grilled Wagyu A5<span class="mq-dot"></span></span>
    <span class="mq-item">150+ Curated Wines<span class="mq-dot"></span></span>
    <span class="mq-item">Chef's Table · 6 Seats<span class="mq-dot"></span></span>
    <span class="mq-item">Private Dining Rooms<span class="mq-dot"></span></span>
    <span class="mq-item">Michelin Recommended · 2026<span class="mq-dot"></span></span>
    <span class="mq-item">Nairobi's Finest Table<span class="mq-dot"></span></span>
    <span class="mq-item">Seasonal Tasting Menus<span class="mq-dot"></span></span>
  </div>
</div>

<!-- ─── PHILOSOPHY / SPLIT ─── -->
<section class="split-section" id="philosophy">
  <div class="split-inner">
    <div class="split-left">
      <div class="s-label rv">Our Philosophy</div>
      <h2 class="s-h rv rv-l" style="margin-bottom:1.5rem">The Art<br><em>of Fire</em></h2>
      <blockquote class="big-quote rv rv-2">
        "A flame is not merely heat — it is intention made visible."
      </blockquote>
      <p class="split-body rv rv-3">
        At Dining Forge we believe exceptional cuisine is theatre, ritual, and memory. 
        Our open hearth burns with sustainably sourced acacia wood. Every dish is 
        born through flame — a choreography of heat, timing, and obsessive craft.
      </p>
      <div class="split-stats rv rv-4">
        <div class="stat-box">
          <span class="stat-n"><span id="sc1">0</span></span>
          <span class="stat-l">Tasting Courses</span>
        </div>
        <div class="stat-box">
          <span class="stat-n"><span id="sc2">0</span><span class="stat-u">+</span></span>
          <span class="stat-l">Wine Labels</span>
        </div>
        <div class="stat-box">
          <span class="stat-n"><span id="sc3">0</span></span>
          <span class="stat-l">Michelin Stars Held</span>
        </div>
      </div>
    </div>
    <div class="split-right rv rv-2">
      <img src="https://images.unsplash.com/photo-1600891964599-f61ba0e24092?w=900&q=85"
           alt="Signature dish" style="width:100%;aspect-ratio:4/5;object-fit:cover;filter:brightness(.6) saturate(.55);display:block;clip-path:polygon(0 0,100% 0,100% 85%,85% 100%,0 100%)" class="clip-rv">
    </div>
  </div>
</section>

<!-- ─── MENU HORIZONTAL ─── -->
<div class="horiz-wrap" id="menu">
  <div class="horiz-head">
    <div>
      <div class="s-label rv">Signature Dishes</div>
      <h2 class="s-h rv rv-l">From the Forge<br><em>to Your Table</em></h2>
    </div>
    <p class="s-body rv rv-2" style="max-width:340px;">Drag to explore · Every plate a story of flame, terroir, and obsession.</p>
  </div>
  <div class="horiz-scroll-area" id="hScroll">
    <div class="horiz-track">
      <div class="menu-card" data-hover="View Dish">
        <div class="menu-card-img">
          <span class="menu-card-cat">Chef's Signature</span>
          <img src="https://images.unsplash.com/photo-1544025162-d76694265947?w=700&q=80" alt="Wagyu">
        </div>
        <div class="menu-card-body">
          <h3 class="menu-card-name">Ember-Grilled<br>Wagyu A5</h3>
          <p class="menu-card-desc">Charcoal & rosemary infused Black Angus, truffle jus, heirloom fondant, pickled red cabbage gel</p>
          <div class="menu-card-footer">
            <span class="menu-price">KES 8,500</span>
            <button class="menu-btn" onclick="openModal()">Reserve</button>
          </div>
        </div>
      </div>
      <div class="menu-card" data-hover="View Dish">
        <div class="menu-card-img">
          <span class="menu-card-cat">Ocean</span>
          <img src="https://images.unsplash.com/photo-1600891964599-f61ba0e24092?w=700&q=80" alt="Lobster">
        </div>
        <div class="menu-card-body">
          <h3 class="menu-card-name">Golden Lobster<br>Thermidor</h3>
          <p class="menu-card-desc">Brandy cream, aged gruyère crust, micro-herb salad, champagne beurre blanc</p>
          <div class="menu-card-footer">
            <span class="menu-price">KES 6,200</span>
            <button class="menu-btn" onclick="openModal()">Reserve</button>
          </div>
        </div>
      </div>
      <div class="menu-card" data-hover="View Dish">
        <div class="menu-card-img">
          <span class="menu-card-cat">Garden</span>
          <img src="https://images.unsplash.com/photo-1414235077428-338989a2e8c0?w=700&q=80" alt="Truffle">
        </div>
        <div class="menu-card-body">
          <h3 class="menu-card-name">Black Truffle<br>Tagliolini</h3>
          <p class="menu-card-desc">Parmigiano Reggiano 30-month, farm egg yolk, shaved Périgord truffle, toasted breadcrumb</p>
          <div class="menu-card-footer">
            <span class="menu-price">KES 4,800</span>
            <button class="menu-btn" onclick="openModal()">Reserve</button>
          </div>
        </div>
      </div>
      <div class="menu-card" data-hover="View Dish">
        <div class="menu-card-img">
          <span class="menu-card-cat">Fire & Grill</span>
          <img src="https://images.unsplash.com/photo-1559847844-5315695dadae?w=700&q=80" alt="Lamb">
        </div>
        <div class="menu-card-body">
          <h3 class="menu-card-name">Forge-Smoked<br>Lamb Rack</h3>
          <p class="menu-card-desc">Za'atar crust, harissa labneh, pomegranate reduction, sumac-spiced jus</p>
          <div class="menu-card-footer">
            <span class="menu-price">KES 5,900</span>
            <button class="menu-btn" onclick="openModal()">Reserve</button>
          </div>
        </div>
      </div>
      <div class="menu-card" data-hover="View Dish">
        <div class="menu-card-img">
          <span class="menu-card-cat">Ocean</span>
          <img src="https://images.unsplash.com/photo-1467003909585-2f8a72700288?w=700&q=80" alt="Scallop">
        </div>
        <div class="menu-card-body">
          <h3 class="menu-card-name">Seared Scallop<br>Trilogy</h3>
          <p class="menu-card-desc">Cauliflower velouté, crispy capers, Sardinian bottarga, preserved lemon oil</p>
          <div class="menu-card-footer">
            <span class="menu-price">KES 4,200</span>
            <button class="menu-btn" onclick="openModal()">Reserve</button>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ─── CHEF ─── -->
<section class="chef-section" id="chef">
  <div class="chef-grid">
    <div class="chef-img-wrap rv">
      <div class="chef-img-frame">
        <img src="https://images.unsplash.com/photo-1577219491135-ce391730fb2c?w=800&q=85" alt="Head Chef">
      </div>
      <div class="chef-badge">
        <span class="chef-badge-num">18+</span>
        <span class="chef-badge-lbl">Years Mastery</span>
      </div>
    </div>
    <div>
      <div class="s-label rv">Head Chef</div>
      <h2 class="chef-name rv rv-l">Chef Amani<br>Odhiambo</h2>
      <div class="chef-title rv rv-2">Executive Chef · Founding Partner</div>
      <p class="chef-bio rv rv-3">Trained at Institut Paul Bocuse in Lyon before apprenticing under Alain Passard in Paris, Chef Amani returned to Nairobi with a singular mission: to prove that African terroir could command the world stage. His cuisine draws on flame, memory, and the extraordinary produce of Kenya's highlands and coast.</p>
      <div class="chef-awards rv rv-4">
        <div class="award-item">
          <span class="award-year">2026</span>
          <span class="award-desc">Michelin Guide East Africa — Recommended</span>
        </div>
        <div class="award-item">
          <span class="award-year">2025</span>
          <span class="award-desc">Africa's 50 Best · #3 Restaurant</span>
        </div>
        <div class="award-item">
          <span class="award-year">2024</span>
          <span class="award-desc">World Gourmet Awards — Chef of the Year (Africa)</span>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ─── TASTING MENU ─── -->
<section class="tasting-section" id="tasting">
  <div class="tasting-inner">
    <div>
      <div class="s-label rv">Twelve-Course Journey</div>
      <h2 class="s-h rv rv-l" style="margin-bottom:3rem">The Grand<br><em>Tasting Menu</em></h2>
      <div class="tasting-course">
        <div class="course-item rv">
          <div></div>
          <div>
            <div class="course-name">Amuse-Bouche Trilogy</div>
            <div class="course-desc">Three bites. Three continents. A manifesto of intent.</div>
            <span class="course-pairing">NV Billecart-Salmon Blanc de Blancs</span>
          </div>
        </div>
        <div class="course-item rv rv-l">
          <div></div>
          <div>
            <div class="course-name">Cold-Smoked Kingfish</div>
            <div class="course-desc">Mombasa coast yellowfin, cucumber granita, roe, dill oil</div>
            <span class="course-pairing">2022 Domaine Leflaive Puligny-Montrachet</span>
          </div>
        </div>
        <div class="course-item rv rv-2">
          <div></div>
          <div>
            <div class="course-name">Truffle Velouté</div>
            <div class="course-desc">Périgord black truffle, Jerusalem artichoke, chestnut foam</div>
            <span class="course-pairing">2020 Château Haut-Brion Blanc</span>
          </div>
        </div>
        <div class="course-item rv rv-3">
          <div></div>
          <div>
            <div class="course-name">Wagyu Tataki</div>
            <div class="course-desc">A5 briefly flame-kissed, ponzu, micro-shiso, black sesame</div>
            <span class="course-pairing">2019 Krug Grande Cuvée</span>
          </div>
        </div>
        <div class="course-item rv rv-4">
          <div></div>
          <div>
            <div class="course-name">Ember-Roasted Porcini</div>
            <div class="course-desc">Mt. Kenya wild porcini, forest floor soil, miso, aged balsamic</div>
            <span class="course-pairing">2018 Domaine de la Romanée-Conti Echezeaux</span>
          </div>
        </div>
        <div class="course-item rv rv-5">
          <div></div>
          <div>
            <div class="course-name">Wagyu Côte de Boeuf</div>
            <div class="course-desc">Charcoal-crusted A5, bone marrow butter, triple-cooked potato</div>
            <span class="course-pairing">2016 Sassicaia Bolgheri</span>
          </div>
        </div>
        <div class="course-item rv">
          <div></div>
          <div>
            <div class="course-name">Pre-Dessert Palate</div>
            <div class="course-desc">Meyer lemon sorbet, prosecco gel, edible silver</div>
          </div>
        </div>
        <div class="course-item rv rv-l">
          <div></div>
          <div>
            <div class="course-name">Valrhona 70% Tart</div>
            <div class="course-desc">Araguani ganache, passionfruit curd, gold leaf, micro-basil</div>
            <span class="course-pairing">2018 Château d'Yquem Sauternes</span>
          </div>
        </div>
      </div>
    </div>
    <div class="tasting-aside rv rv-2">
      <img class="tasting-img" src="https://images.unsplash.com/photo-1544025162-d76694265947?w=700&q=85" alt="Tasting course">
      <div class="tasting-price-tag">
        <div>
          <span class="tasting-price-lbl">Per person, excluding wine</span>
          <div style="font-size:.55rem;color:var(--sm);margin-top:.3rem;letter-spacing:.12em">Wine pairing +KES 12,000</div>
        </div>
        <span class="tasting-price-num">KES 22,000</span>
      </div>
      <div style="margin-top:1.5rem">
        <button class="btn-fire" style="width:100%;text-align:center;display:block;padding:1.2rem" onclick="openModal()"><span>✦ Book the Full Journey</span></button>
      </div>
    </div>
  </div>
</section>

<!-- ─── GALLERY ─── -->
<section class="gallery-section">
  <div class="s-label rv">The Visual Story</div>
  <h2 class="s-h rv rv-l">Scenes from<br><em>the Forge</em></h2>
  <div class="gallery-grid">
    <div class="g-item g-item-1 rv">
      <img src="https://images.unsplash.com/photo-1414235077428-338989a2e8c0?w=800&q=80" alt="">
      <div class="g-cap"><span class="g-cap-text">The dining room at dusk</span></div>
    </div>
    <div class="g-item g-item-2 rv rv-l">
      <img src="https://images.unsplash.com/photo-1544025162-d76694265947?w=600&q=80" alt="">
      <div class="g-cap"><span class="g-cap-text">Wagyu A5 resting</span></div>
    </div>
    <div class="g-item g-item-3 rv rv-2">
      <img src="https://images.unsplash.com/photo-1600891964599-f61ba0e24092?w=500&q=80" alt="">
      <div class="g-cap"><span class="g-cap-text">Lobster Thermidor</span></div>
    </div>
    <div class="g-item g-item-4 rv rv-3">
      <img src="https://images.unsplash.com/photo-1559847844-5315695dadae?w=600&q=80" alt="">
      <div class="g-cap"><span class="g-cap-text">Forge-smoked lamb</span></div>
    </div>
    <div class="g-item g-item-5 rv rv-4">
      <img src="https://images.unsplash.com/photo-1467003909585-2f8a72700288?w=600&q=80" alt="">
      <div class="g-cap"><span class="g-cap-text">Scallop trilogy</span></div>
    </div>
    <div class="g-item g-item-6 rv rv-l">
      <img src="https://images.unsplash.com/photo-1577219491135-ce391730fb2c?w=500&q=80" alt="">
      <div class="g-cap"><span class="g-cap-text">Chef at the hearth</span></div>
    </div>
    <div class="g-item g-item-7 rv rv-2">
      <img src="https://images.unsplash.com/photo-1414235077428-338989a2e8c0?w=800&q=75" alt="">
      <div class="g-cap"><span class="g-cap-text">The chef's table</span></div>
    </div>
  </div>
</section>

<!-- ─── TESTIMONIALS ─── -->
<section class="test-section">
  <div class="s-label rv" style="display:inline-flex">Guest Voices</div>
  <h2 class="s-h rv rv-l">What They<br><em>Remember</em></h2>
  <div class="test-track-wrap">
    <div class="test-item rv">
      <div class="test-idx">01</div>
      <p class="test-body">"The chef's table was an absolute revelation. Twelve courses, zero compromise. The Wagyu tataki alone is reason to fly to Nairobi. This is dining at its absolute zenith."</p>
      <div class="test-author">
        <div class="test-stars">★★★★★</div>
        <div class="test-author-name">Amara Wanjiku</div>
        <div class="test-author-meta">Nairobi · Google Reviews</div>
      </div>
    </div>
    <div class="test-item rv rv-l">
      <div class="test-idx">02</div>
      <p class="test-body">"I've dined in London, Tokyo, and Cape Town. Dining Forge stands proudly among the world's best. The sommelier's wine pairing was impeccable — not a single false note across twelve courses."</p>
      <div class="test-author">
        <div class="test-stars">★★★★★</div>
        <div class="test-author-name">Marc Beaumont</div>
        <div class="test-author-meta">London · Food Writer, The Guardian</div>
      </div>
    </div>
    <div class="test-item rv rv-2">
      <div class="test-idx">03</div>
      <p class="test-body">"Our anniversary in the private room was perfection. Every detail handled with quiet grace. The truffle tagliolini will haunt me forever. We'll be back before the year is out."</p>
      <div class="test-author">
        <div class="test-stars">★★★★★</div>
        <div class="test-author-name">David & Kezia Mutua</div>
        <div class="test-author-meta">Nairobi · TripAdvisor</div>
      </div>
    </div>
    <div class="test-item rv rv-3">
      <div class="test-idx">04</div>
      <p class="test-body">"Chef Amani's mastery of fire transforms what could be mere food into something transcendent. The ember-roasted porcini course was a spiritual experience."</p>
      <div class="test-author">
        <div class="test-stars">★★★★★</div>
        <div class="test-author-name">Priya Sharma</div>
        <div class="test-author-meta">Mumbai · Condé Nast Traveller</div>
      </div>
    </div>
  </div>
</section>

<!-- ─── RESERVATION ─── -->
<section class="res-section" id="reserve">
  <div class="res-left">
    <img src="https://images.unsplash.com/photo-1414235077428-338989a2e8c0?w=900&q=75" alt="">
    <div class="res-left-overlay"></div>
    <div class="res-left-text">
      <div class="res-left-big">Reserve<br>Your<br>Moment</div>
      <div class="res-left-sub">Westlands · Nairobi · Daily 12PM–11PM</div>
    </div>
  </div>
  <div class="res-right">
    <span class="s-label rv">Book a Table</span>
    <h2 class="res-h rv rv-l">Join us at<br>the Forge</h2>
    <form onsubmit="e=>e.preventDefault()">
      <div class="f-row">
        <div class="f-group rv rv-2">
          <label class="f-label">First Name</label>
          <input class="f-input" type="text" placeholder="James" required>
        </div>
        <div class="f-group rv rv-2">
          <label class="f-label">Last Name</label>
          <input class="f-input" type="text" placeholder="Kariuki" required>
        </div>
      </div>
      <div class="f-group rv rv-3">
        <label class="f-label">Email</label>
        <input class="f-input" type="email" placeholder="james@example.com" required>
      </div>
      <div class="f-row">
        <div class="f-group rv rv-3">
          <label class="f-label">Date</label>
          <input class="f-input" type="date" required>
        </div>
        <div class="f-group rv rv-3">
          <label class="f-label">Time</label>
          <select class="f-sel">
            <option>12:00 PM</option><option>1:00 PM</option><option>2:00 PM</option>
            <option>6:00 PM</option><option>7:00 PM</option><option selected>8:00 PM</option>
            <option>9:00 PM</option>
          </select>
        </div>
      </div>
      <div class="f-row">
        <div class="f-group rv rv-4">
          <label class="f-label">Guests</label>
          <select class="f-sel">
            <option>1 Guest</option><option selected>2 Guests</option>
            <option>3 Guests</option><option>4 Guests</option>
            <option>5–8 Guests</option><option>Private Event (8+)</option>
          </select>
        </div>
        <div class="f-group rv rv-4">
          <label class="f-label">Experience</label>
          <select class="f-sel">
            <option>À la carte</option>
            <option>Tasting Menu (12 courses)</option>
            <option>Chef's Table</option>
            <option>Private Dining</option>
          </select>
        </div>
      </div>
      <div class="f-group rv rv-5">
        <label class="f-label">Special Requests</label>
        <textarea class="f-note" placeholder="Dietary requirements, occasion, preferences…"></textarea>
      </div>
      <button type="submit" class="f-submit rv rv-5" onclick="event.preventDefault();openModal()">✦ Confirm Reservation</button>
    </form>
  </div>
</section>

<!-- INFO BAR -->
<div class="info-bar">
  <div class="info-cell rv">
    <span class="info-icon">📍</span>
    <span class="info-lbl">Address</span>
    <div class="info-val">Westlands Road<br>The Forge Tower, Nairobi</div>
  </div>
  <div class="info-cell rv rv-l">
    <span class="info-icon">📞</span>
    <span class="info-lbl">Reservations</span>
    <div class="info-val">+254 715 883 594</div>
    <div class="info-sub">Daily 12:00 PM – 11:00 PM EAT</div>
  </div>
  <div class="info-cell rv rv-2">
    <span class="info-icon">✉️</span>
    <span class="info-lbl">Events & Partnerships</span>
    <div class="info-val">events@diningforge.com</div>
    <div class="info-sub">Response within 4 hours</div>
  </div>
  <div class="info-cell rv rv-3">
    <span class="info-icon">🎵</span>
    <span class="info-lbl">Live Sessions</span>
    <div class="info-val">Fri & Sat Evenings</div>
    <div class="info-sub">Jazz & acoustic from 7:30 PM</div>
  </div>
</div>

<!-- FOOTER -->
<footer>
  <div class="foot-grid">
    <div>
      <span class="foot-brand">Dining Forge</span>
      <span class="foot-sub">Nairobi · Est. 2026</span>
      <p class="foot-copy">Where culinary art meets fire and elegance. Nairobi's most celebrated fine dining destination — forging extraordinary experiences, one flame at a time.</p>
      <div class="foot-socials">
        <a href="#" class="foot-soc">IG</a>
        <a href="#" class="foot-soc">FB</a>
        <a href="#" class="foot-soc">𝕏</a>
        <a href="#" class="foot-soc">TA</a>
      </div>
    </div>
    <div>
      <span class="foot-col-title">Navigate</span>
      <ul class="foot-links">
        <li><a href="#philosophy">Our Philosophy</a></li>
        <li><a href="#menu">Signature Menu</a></li>
        <li><a href="#chef">Head Chef</a></li>
        <li><a href="#tasting">Tasting Menu</a></li>
        <li><a href="#reserve">Reserve</a></li>
      </ul>
    </div>
    <div>
      <span class="foot-col-title">Reservations</span>
      <ul class="foot-links">
        <li><a href="register.php">Create Account</a></li>
        <li><a href="login.php">Sign In</a></li>
        <li><a href="#" onclick="openModal();return false">Chef's Table</a></li>
        <li><a href="#" onclick="openModal();return false">Private Dining</a></li>
        <li><a href="#">Gift Vouchers</a></li>
      </ul>
    </div>
    <div>
      <span class="foot-col-title">Hours</span>
      <ul class="foot-links">
        <li><a href="#">Lunch · Tue–Sun 12–3PM</a></li>
        <li><a href="#">Dinner · Tue–Sun 6–11PM</a></li>
        <li><a href="#">Tasting Menu · By reservation</a></li>
        <li><a href="#">Closed Mondays</a></li>
      </ul>
    </div>
  </div>
  <div class="foot-bottom">
    <span>© 2026 Dining Forge — Fine Dining, Nairobi. All rights reserved.</span>
    <span>Michelin Guide Recommended 2026 · Africa's 50 Best #3</span>
  </div>
</footer>

<script>
/* ══════════════════════════════════════
   FIRE CANVAS (particle system)
══════════════════════════════════════ */
(function(){
  const canvas = document.getElementById('fireCanvas');
  const ctx = canvas.getContext('2d');
  let W, H, particles = [];
  function resize(){ W = canvas.width = window.innerWidth; H = canvas.height = window.innerHeight; }
  resize(); window.addEventListener('resize', resize);
  class Particle {
    constructor(){
      this.x = W * (.3 + Math.random() * .4);
      this.y = H * (.85 + Math.random() * .15);
      this.vx = (Math.random()-.5) * 1.2;
      this.vy = -(2 + Math.random() * 4);
      this.life = 1; this.decay = .008 + Math.random() * .015;
      this.size = 4 + Math.random() * 18;
      this.hue = 20 + Math.random() * 40;
    }
    update(){
      this.x += this.vx + Math.sin(Date.now()*.001 + this.y*.01)*.4;
      this.y += this.vy;
      this.vy *= .995;
      this.life -= this.decay;
      this.size *= .995;
    }
    draw(){
      const a = this.life;
      const g = ctx.createRadialGradient(this.x,this.y,0,this.x,this.y,this.size);
      g.addColorStop(0, `hsla(${this.hue},100%,80%,${a*0.6})`);
      g.addColorStop(.4, `hsla(${this.hue},100%,55%,${a*0.3})`);
      g.addColorStop(1, `hsla(${this.hue},80%,30%,0)`);
      ctx.fillStyle = g;
      ctx.beginPath();
      ctx.arc(this.x, this.y, this.size, 0, Math.PI*2);
      ctx.fill();
    }
  }
  function loop(){
    ctx.fillStyle = 'rgba(8,7,6,.12)';
    ctx.fillRect(0,0,W,H);
    for(let i=0;i<4;i++) particles.push(new Particle());
    particles = particles.filter(p=>p.life>0);
    particles.forEach(p=>{ p.update(); p.draw(); });
    requestAnimationFrame(loop);
  }
  loop();
})();

/* ══════════════════════════════════════
   LOADER
══════════════════════════════════════ */
window.addEventListener('load', ()=>{
  const pct = document.getElementById('loaderPct');
  const texts = ['Igniting the hearth…','Tempering the blades…','Plating the experience…','Opening the Forge…'];
  let i = 0;
  const iv = setInterval(()=>{
    if(i < texts.length){ pct.textContent = texts[i++]; }
    else clearInterval(iv);
  }, 500);
  setTimeout(()=>{
    document.getElementById('loader').classList.add('out');
  }, 2600);
});

/* ══════════════════════════════════════
   CURSOR
══════════════════════════════════════ */
const cd = document.getElementById('cd');
const cr = document.getElementById('cr');
const crl = document.getElementById('cr-label');
let mx=0, my=0, rx=0, ry=0;
document.addEventListener('mousemove', e=>{ mx=e.clientX; my=e.clientY; });
function animCursor(){
  cd.style.left = mx+'px'; cd.style.top = my+'px';
  rx += (mx-rx)*.1; ry += (my-ry)*.1;
  cr.style.left = rx+'px'; cr.style.top = ry+'px';
  crl.style.left = rx+'px'; crl.style.top = ry+'px';
  requestAnimationFrame(animCursor);
}
animCursor();
document.querySelectorAll('[data-hover]').forEach(el=>{
  el.addEventListener('mouseenter',()=>{ cr.classList.add('txt'); crl.textContent=el.dataset.hover; crl.classList.add('show'); });
  el.addEventListener('mouseleave',()=>{ cr.classList.remove('txt'); crl.classList.remove('show'); });
});
document.querySelectorAll('a,button,.menu-card,.g-item,.test-item,.info-cell,.stat-box,.course-item').forEach(el=>{
  el.addEventListener('mouseenter',()=>cr.classList.add('mag'));
  el.addEventListener('mouseleave',()=>cr.classList.remove('mag'));
});

/* ══════════════════════════════════════
   NAV SCROLL
══════════════════════════════════════ */
window.addEventListener('scroll',()=>{
  document.getElementById('nav').classList.toggle('stuck', window.scrollY > 60);
});

/* ══════════════════════════════════════
   HERO PARALLAX
══════════════════════════════════════ */
const heroImg = document.querySelector('.hero-media img');
window.addEventListener('scroll',()=>{
  if(heroImg) heroImg.style.transform = `translateY(${window.scrollY*.22}px) scale(1.08)`;
});

/* ══════════════════════════════════════
   COUNT-UP
══════════════════════════════════════ */
function countUp(el, target, duration=1800){
  let start = 0; const step = target/duration*16;
  const tick = ()=>{
    start = Math.min(start+step, target);
    el.firstChild.textContent = Math.floor(start);
    if(start < target) requestAnimationFrame(tick);
  };
  tick();
}
let heroCountDone = false;
const heroCountObs = new IntersectionObserver(entries=>{
  if(!heroCountDone && entries[0].isIntersecting){
    heroCountDone = true;
    setTimeout(()=>{
      countUp(document.getElementById('c1'), 12);
      countUp(document.getElementById('c2'), 150);
      countUp(document.getElementById('c3'), 8);
      countUp(document.getElementById('sc1'), 12);
      countUp(document.getElementById('sc2'), 150);
      countUp(document.getElementById('sc3'), 3);
    }, 3200);
  }
}, {threshold:.3});
const heroEl = document.querySelector('.hero');
if(heroEl) heroCountObs.observe(heroEl);

/* ══════════════════════════════════════
   REVEAL ON SCROLL
══════════════════════════════════════ */
const rvObs = new IntersectionObserver(entries=>{
  entries.forEach(e=>{ if(e.isIntersecting) e.target.classList.add('in'); });
},{threshold:.1});
document.querySelectorAll('.rv, .clip-rv').forEach(el=>rvObs.observe(el));

/* ══════════════════════════════════════
   HORIZONTAL DRAG SCROLL
══════════════════════════════════════ */
(function(){
  const s = document.getElementById('hScroll');
  if(!s) return;
  let isDown=false, startX, scrollLeft;
  s.addEventListener('mousedown', e=>{ isDown=true; s.style.cursor='grabbing'; startX=e.pageX-s.offsetLeft; scrollLeft=s.scrollLeft; });
  s.addEventListener('mouseleave',()=>{ isDown=false; s.style.cursor='grab'; });
  s.addEventListener('mouseup',()=>{ isDown=false; s.style.cursor='grab'; });
  s.addEventListener('mousemove',e=>{ if(!isDown) return; e.preventDefault(); const x=e.pageX-s.offsetLeft; s.scrollLeft=scrollLeft-(x-startX)*1.3; });
})();

/* ══════════════════════════════════════
   MODAL
══════════════════════════════════════ */
function openModal(){ document.getElementById('modal').classList.add('on'); }
function closeModal(){ document.getElementById('modal').classList.remove('on'); }
document.addEventListener('keydown', e=>{ if(e.key==='Escape') closeModal(); });

/* ══════════════════════════════════════
   SMOOTH SCROLL
══════════════════════════════════════ */
document.querySelectorAll('a[href^="#"]').forEach(a=>{
  a.addEventListener('click',function(e){
    const id=this.getAttribute('href');
    if(id==='#'||id==='#modal') return;
    const t=document.querySelector(id);
    if(t){ e.preventDefault(); t.scrollIntoView({behavior:'smooth',block:'start'}); }
  });
});
</script>
</body>
</html>