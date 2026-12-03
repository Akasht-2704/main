<?php
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/includes/panel.php';

$q = isset($_GET['q']) ? txp_normalize_q($_GET['q']) : '';
$manufacturerCode = $q !== '' ? txp_manufacturer_code_from_q($q) : '';

$result = null;
$product = null;
$status = '';
$error = '';

if ($q === '') {
    $error = 'QR code missing. Open this page with ?q=YOURCODE';
} else {
    $result = txp_fetch_product_by_qr($q);
    if (!$result['ok']) {
        $error = $result['error'] !== '' ? $result['error'] : 'Unable to fetch product details';
    } else {
        $body = $result['body'];
        if (!empty($body['success']) && !empty($body['data']) && is_array($body['data'])) {
            $product = $body['data'];
            $status = isset($product['status']) ? (string) $product['status'] : 'valid';
        } else {
            $error = !empty($body['message']) ? (string) $body['message'] : 'Invalid or unknown code';
            $status = 'invalid';
        }
    }
}

$page_title = $product && !empty($product['productName'])
    ? (htmlspecialchars($product['productName'], ENT_QUOTES, 'UTF-8') . ' — Trustxpro')
    : 'Product verification — Trustxpro';
$page_description = 'Verify Trustxpro product details from a scanned QR code.';
$page_canonical = 'https://trustxpro.in/i';
$nav_home = '/';
$nav_prefix = '/';

require dirname(__DIR__) . '/includes/head.php';
require dirname(__DIR__) . '/includes/header.php';
?>

  <main id="main">
    <header class="page-hero">
      <div class="page-hero__inner">
        <p class="eyebrow">Product check</p>
        <h1>Product details</h1>
        <p>Scanned code lookup — no login, no points. Read-only verification.</p>
      </div>
    </header>

    <section class="content-page">
      <div class="content-page__inner">
        <?php if ($error !== '' && !$product): ?>
          <article class="verify-card verify-card--error">
            <p class="verify-card__status">Could not verify</p>
            <h2><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></h2>
            <?php if ($q !== ''): ?>
              <p class="verify-card__meta">Code: <code><?php echo htmlspecialchars($q, ENT_QUOTES, 'UTF-8'); ?></code></p>
            <?php endif; ?>
            <?php if ($manufacturerCode !== ''): ?>
              <p class="verify-card__meta">Manufacturer code: <code><?php echo htmlspecialchars($manufacturerCode, ENT_QUOTES, 'UTF-8'); ?></code></p>
            <?php endif; ?>
          </article>
        <?php elseif ($product): ?>
          <article class="verify-card">
            <p class="verify-card__status verify-card__status--<?php echo htmlspecialchars($status, ENT_QUOTES, 'UTF-8'); ?>">
              <?php echo htmlspecialchars(strtoupper($status !== '' ? $status : 'valid'), ENT_QUOTES, 'UTF-8'); ?>
            </p>
            <h2><?php echo htmlspecialchars((string) ($product['productName'] ?? 'Product'), ENT_QUOTES, 'UTF-8'); ?></h2>
            <?php if (!empty($product['verificationText'])): ?>
              <p class="verify-card__note"><?php echo htmlspecialchars((string) $product['verificationText'], ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endif; ?>

            <dl class="verify-fields">
              <?php if (!empty($product['categoryName'])): ?>
                <div><dt>Category</dt><dd><?php echo htmlspecialchars((string) $product['categoryName'], ENT_QUOTES, 'UTF-8'); ?></dd></div>
              <?php endif; ?>
              <?php if (!empty($product['batchNumber'])): ?>
                <div><dt>Batch</dt><dd><?php echo htmlspecialchars((string) $product['batchNumber'], ENT_QUOTES, 'UTF-8'); ?></dd></div>
              <?php endif; ?>
              <?php if (!empty($product['dateOfMfg'])): ?>
                <div><dt>Date of mfg</dt><dd><?php echo htmlspecialchars((string) $product['dateOfMfg'], ENT_QUOTES, 'UTF-8'); ?></dd></div>
              <?php endif; ?>
              <?php if (isset($product['productMrp']) && $product['productMrp'] !== '' && $product['productMrp'] !== null): ?>
                <div><dt>MRP</dt><dd><?php echo htmlspecialchars((string) $product['productMrp'], ENT_QUOTES, 'UTF-8'); ?></dd></div>
              <?php endif; ?>
              <?php if (!empty($product['couponCode'])): ?>
                <div><dt>Code</dt><dd><?php echo htmlspecialchars((string) $product['couponCode'], ENT_QUOTES, 'UTF-8'); ?></dd></div>
              <?php endif; ?>
            </dl>
          </article>
        <?php endif; ?>

        <p class="verify-help">
          Need help? <a href="/contact">Contact us</a> or see <a href="/faq">FAQ</a>.
        </p>
      </div>
    </section>
  </main>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
