<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['label', 'value', 'icon' => 'chart', 'tone' => 'blue', 'href' => null, 'hint' => null]));

foreach ($attributes->all() as $__key => $__value) {
    if (in_array($__key, $__propNames)) {
        $$__key = $$__key ?? $__value;
    } else {
        $__newAttributes[$__key] = $__value;
    }
}

$attributes = new \Illuminate\View\ComponentAttributeBag($__newAttributes);

unset($__propNames);
unset($__newAttributes);

foreach (array_filter((['label', 'value', 'icon' => 'chart', 'tone' => 'blue', 'href' => null, 'hint' => null]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<?php ($tag = $href ? 'a' : 'div'); ?>
<<?php echo e($tag); ?> <?php if($href): ?> href="<?php echo e($href); ?>" <?php endif; ?> <?php echo e($attributes->class(['stat', 'stat-'.$tone])); ?>>
    <span class="l"><?php echo e($label); ?></span>
    <span class="v"><?php echo e($value); ?></span>
    <?php if($hint): ?><span class="h"><?php echo e($hint); ?></span><?php endif; ?>
</<?php echo e($tag); ?>>
<?php /**PATH C:\Users\HP\Documents\siges\resources\views/components/stat.blade.php ENDPATH**/ ?>