<?php
  // Get wp page id
  $company_id = get_the_ID();

  // ACF
  $plaats = get_field('woonplaats', $company_id);
?>

<?php if ($plaats): ?>
  <!-- wp:paragraph -->
  <p class="plaats"><?php echo $plaats; ?></p>
  <!-- /wp:paragraph -->
<?php endif; ?>
