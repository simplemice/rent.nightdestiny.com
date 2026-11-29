<?php
/** Visible FAQ (the same Q&A is emitted as FAQPage JSON-LD by the controller). @var array $faq @var ?string $title */
if (empty($faq)) { return; }
?>
<section class="faq" aria-labelledby="faq-h">
  <h2 id="faq-h" class="h3"><?=$title ?? __('faq.h')?></h2>
  <?php foreach ($faq as $i => $f): ?>
    <details class="faq__item"<?= $i === 0 ? ' open' : '' ?>>
      <summary><h3 class="faq__q"><?=\Rent\View::e($f['q'])?></h3></summary>
      <div class="faq__a"><p><?= /* trusted content from content/*.php */ $f['a'] ?></p></div>
    </details>
  <?php endforeach ?>
</section>
