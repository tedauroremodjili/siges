<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['name', 'label' => null, 'type' => 'text', 'value' => null, 'hint' => null, 'required' => false]));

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

foreach (array_filter((['name', 'label' => null, 'type' => 'text', 'value' => null, 'hint' => null, 'required' => false]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<?php ($key = str_replace(['[', ']'], ['.', ''], $name)); ?>
<div class="field">
    <?php if($label): ?><label for="f-<?php echo e($key); ?>"><?php echo e($label); ?><?php if($required): ?> *<?php endif; ?></label><?php endif; ?>
    <?php if($type === 'textarea'): ?>
        <textarea name="<?php echo e($name); ?>" id="f-<?php echo e($key); ?>" <?php echo e($attributes); ?> <?php if($required): echo 'required'; endif; ?>><?php echo e(old($key, $value)); ?></textarea>
    <?php else: ?>
        <input type="<?php echo e($type); ?>" name="<?php echo e($name); ?>" id="f-<?php echo e($key); ?>" value="<?php echo e($type === 'password' || $type === 'file' ? '' : old($key, $value)); ?>" <?php echo e($attributes); ?> <?php if($required): echo 'required'; endif; ?>>
    <?php endif; ?>
    <?php if($hint): ?><div class="hint"><?php echo e($hint); ?></div><?php endif; ?>
    <?php $__errorArgs = [$key];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="err"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
</div>
<?php /**PATH C:\Users\HP\Documents\siges\resources\views/components/field.blade.php ENDPATH**/ ?>