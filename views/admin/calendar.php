<?php declare(strict_types=1); ?>
<section class="hero">
  <div><h1>Calendar</h1><p class="sub" id="calsub">Loading events…</p></div>
  <div class="btns">
    <button class="btn" type="button" id="todayBtn"><svg class="i"><use href="#cal"/></svg>Today</button>
  </div>
</section>

<section class="cal-grid" id="bo-cal" data-url="index.php?action=admin_calendar_data">
  <article class="card">
    <div class="head">
      <div class="cal-nav">
        <button class="icon-btn" type="button" id="prev" aria-label="Previous month"><svg class="i"><use href="#left"/></svg></button>
        <h2 id="mt"></h2>
        <button class="icon-btn" type="button" id="next" aria-label="Next month"><svg class="i"><use href="#right"/></svg></button>
      </div>
    </div>
    <div class="legend" id="legend"></div>
    <div class="dow"><span>MON</span><span>TUE</span><span>WED</span><span>THU</span><span>FRI</span><span>SAT</span><span>SUN</span></div>
    <div class="days" id="days"></div>
  </article>
  <div class="stack">
    <article class="card"><h3 style="font-weight:600">Today</h3><p class="muted" id="todayDate"></p><div class="today-list" id="todayList"></div></article>
    <article class="card"><h3 style="font-weight:600">This week</h3><p class="muted">Events by category</p><div id="bars"></div></article>
  </div>
</section>
<noscript><p class="muted">JavaScript is required to display the calendar.</p></noscript>
<script src="assets/js/admin-calendar.js" defer></script>
