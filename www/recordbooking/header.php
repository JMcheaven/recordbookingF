<!-- Header include for CarWashS - include this file from pages in the CarWashS folder:
  <?php include __DIR__ . '/header.php'; ?> -->
<nav class="site-header" id="siteHeader">
  <div class="nav-inner">
    <div class="nav-left" style="display:flex;align-items:center;gap:12px">
      <button class="nav-toggle" id="navToggle" aria-expanded="false" aria-controls="mainNav">
        <span class="hamburger" aria-hidden="true"></span>
        <span class="sr-only">Toggle navigation</span>
      </button>

      <a href="/" class="site-title nav-brand" aria-label="Home">
        <span class="brand">The Crew Car Wash</span>
      </a>
    </div>

    <div class="main-nav" id="mainNav" role="navigation" aria-label="Primary">
      <ul>
        <li><a href="homepage.php" title="Choose Services Here">Services</a></li>
        <li><a href="client.php" title="Add Client Here">Client</a></li>
        <li><a href="staff.php" title="Add Staff Here">Staff</a></li>
      </ul>
    </div>

    <div class="user-block" style="position:relative">
      <button id="userBtn" class="user-toggle" aria-haspopup="true" aria-expanded="false" aria-controls="userMenu">
        <span class="user-avatar" aria-hidden="true">👤</span>
      </button>
      <div id="userMenu" class="user-menu" role="menu" hidden>
        <a href="homepage.php" role="menuitem">Services</a>
        <a href="client.php" role="menuitem">Client</a>
        <a href="staff.php" role="menuitem">Staff</a>
      </div>
    </div>
  </div>
</nav>

<script src="nav.js" defer></script>
<!-- Twemoji: replace unicode emojis with SVG icons (uses CDN-hosted SVGs) -->
<script src="https://twemoji.maxcdn.com/v/latest/twemoji.min.js" crossorigin="anonymous" defer></script>
<script defer>
  document.addEventListener('DOMContentLoaded', function () {
    if (window.twemoji && document.body) {
      try {
        twemoji.parse(document.body, { folder: 'svg', ext: '.svg' });
      } catch (e) {
        console.warn('Twemoji parse failed', e);
      }
    }
  });
</script>
