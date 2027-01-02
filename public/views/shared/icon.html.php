<?php
$uiIconPaths = [
    'arrow-left' => '<path d="M19 12H5m6 6-6-6 6-6"></path>',
    'arrow-right' => '<path d="M5 12h14m-6-6 6 6-6 6"></path>',
    'plus' => '<path d="M12 5v14M5 12h14"></path>',
];

if (!isset($uiIconPaths[$uiIconName ?? ''])) {
    throw new \LogicException('Unknown UI icon.');
}
?>
<svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
    <?= $uiIconPaths[$uiIconName] ?>
</svg>
