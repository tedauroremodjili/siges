
<?php ($a = $school->settings['appearance'] ?? []); ?>
<?php ($fields = [
    'primary' => [__('Main colour'), __('Buttons, links, selections')],
    'sidebar' => [__('Menu colour'), __('Background of the side menu')],
    'accent' => [__('Accent colour'), __('Active menu item, hover, highlights')],
    'highlight' => [__('Highlight colour'), __('Markers and decorative lines')],
]); ?>
<?php if (isset($component)) { $__componentOriginal53747ceb358d30c0105769f8471417f6 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal53747ceb358d30c0105769f8471417f6 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.card','data' => ['title' => __('Appearance'),'icon' => 'settings','id' => 'appearance']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('card'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Appearance')),'icon' => 'settings','id' => 'appearance']); ?>
    <p class="muted small"><?php echo e(__('Personalise the workspace of your school: everyone in the school sees these colours and the logo.')); ?></p>
    <input type="hidden" name="appearance[mode]" value="custom" id="ap-mode">

    <?php if($palette): ?>
        <div class="field">
            <label><?php echo e(__('Colours found in your logo')); ?></label>
            <div class="ap-swatches">
                <?php $__currentLoopData = $palette; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $color): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <button type="button" class="ap-swatch" data-color="<?php echo e($color); ?>" style="background:<?php echo e($color); ?>" title="<?php echo e($color); ?> — <?php echo e(__('click to use for the selected colour')); ?>"></button>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <button type="button" class="btn btn-sm" id="ap-from-logo"
                        data-theme='<?php echo json_encode($suggested->toArray(), 15, 512) ?>'><?php echo e(__('Use the logo colours')); ?></button>
            </div>
        </div>
    <?php elseif($school->logo_path): ?>
        <p class="muted small"><?php echo e(__('No distinct colour was found in the logo (black, white or grey logo): choose the colours below.')); ?></p>
    <?php else: ?>
        <p class="muted small"><?php echo e(__('Upload your logo to get colours that match it.')); ?></p>
    <?php endif; ?>

    <div class="grid g2">
        <?php $__currentLoopData = $fields; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => [$label, $hint]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div class="field">
                <label for="ap-<?php echo e($key); ?>"><?php echo e($label); ?></label>
                <div class="ap-color">
                    <input type="color" id="ap-<?php echo e($key); ?>" name="appearance[<?php echo e($key); ?>]" value="<?php echo e(old('appearance.'.$key, $theme->{$key})); ?>" data-default="<?php echo e(\App\Domain\School\Branding\Theme::DEFAULTS[$key]); ?>">
                    <code class="ap-hex"><?php echo e($theme->{$key}); ?></code>
                </div>
                <div class="hint"><?php echo e($hint); ?></div>
                <?php $__errorArgs = ['appearance.'.$key];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="err"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>

    <label class="check"><input type="hidden" name="appearance[show_logo]" value="0"><input type="checkbox" name="appearance[show_logo]" value="1" <?php if($theme->showLogo): echo 'checked'; endif; ?>> <?php echo e(__('Show the school logo in the menu')); ?></label>
    <label class="check"><input type="hidden" name="appearance[follow_logo]" value="0"><input type="checkbox" name="appearance[follow_logo]" value="1" <?php if($a['follow_logo'] ?? false): echo 'checked'; endif; ?>> <?php echo e(__('Adapt the colours automatically when a new logo is uploaded')); ?></label>

    <div class="field" style="margin-top:12px">
        <label><?php echo e(__('Preview')); ?></label>
        <div class="ap-preview" id="ap-preview">
            <div class="ap-side">
                <?php if($school->logo_path): ?><img src="<?php echo e(asset('storage/'.$school->logo_path)); ?>" alt=""><?php endif; ?>
                <span class="ap-line"></span>
                <span class="ap-item ap-active"><?php echo e(__('Dashboard')); ?></span>
                <span class="ap-item"><?php echo e(__('Students')); ?></span>
                <span class="ap-item"><?php echo e(__('Report cards')); ?></span>
            </div>
            <div class="ap-body">
                <strong><?php echo e($school->name); ?></strong>
                <a href="#appearance" onclick="return false"><?php echo e(__('A link')); ?></a>
                <span><span class="ap-btn"><?php echo e(__('Save')); ?></span> <span class="ap-chip"><?php echo e(__('Published')); ?></span></span>
            </div>
        </div>
    </div>
    <button type="button" class="btn btn-sm" id="ap-reset"><?php echo e(__('Restore the SIGES colours')); ?></button>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal53747ceb358d30c0105769f8471417f6)): ?>
<?php $attributes = $__attributesOriginal53747ceb358d30c0105769f8471417f6; ?>
<?php unset($__attributesOriginal53747ceb358d30c0105769f8471417f6); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal53747ceb358d30c0105769f8471417f6)): ?>
<?php $component = $__componentOriginal53747ceb358d30c0105769f8471417f6; ?>
<?php unset($__componentOriginal53747ceb358d30c0105769f8471417f6); ?>
<?php endif; ?>

<?php $__env->startPush('scripts'); ?>
<style>
    .ap-swatches{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
    .ap-swatch{width:30px;height:30px;border-radius:50%;border:2px solid #fff;box-shadow:0 0 0 1px var(--line-2,#ccc);cursor:pointer;padding:0}
    .ap-color{display:flex;align-items:center;gap:8px}.ap-color input[type=color]{width:46px;height:34px;padding:2px;cursor:pointer}
    .ap-color.selected input{outline:2px solid var(--primary)}
    .ap-preview{display:flex;border:1px solid var(--line);border-radius:10px;overflow:hidden;min-height:150px}
    .ap-side{width:150px;padding:10px;display:flex;flex-direction:column;gap:4px}
    .ap-side img{max-width:100%;max-height:40px;object-fit:contain;background:#fff;border-radius:6px;padding:3px;margin-bottom:4px}
    .ap-line{height:3px;border-radius:3px;margin-bottom:6px}
    .ap-item{font-size:12px;padding:5px 8px;border-radius:6px}
    .ap-body{flex:1;padding:14px;display:flex;flex-direction:column;gap:10px;background:var(--bg,#f5f7fa)}
    .ap-btn{display:inline-block;padding:5px 12px;border-radius:6px;font-size:12px;font-weight:600}
    .ap-chip{display:inline-block;padding:2px 9px;border-radius:999px;font-size:11px}
</style>
<script>
(function () {
    const card = document.getElementById('appearance');
    if (!card) return;
    const keys = ['primary', 'sidebar', 'accent', 'highlight'];
    const input = (k) => document.getElementById('ap-' + k);
    let selected = 'primary';

    // Colour helpers (same rules as App\Domain\School\Branding\Theme).
    const rgb = (h) => [1, 3, 5].map((i) => parseInt(h.substr(i, 2), 16));
    const hex = (c) => '#' + c.map((v) => Math.max(0, Math.min(255, Math.round(v))).toString(16).padStart(2, '0')).join('');
    const mix = (a, b, w) => { const x = rgb(a), y = rgb(b); return hex(x.map((v, i) => v + (y[i] - v) * w)); };
    const lum = (h) => { const c = rgb(h).map((v) => { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); }); return 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2]; };
    const contrast = (a, b) => { const l = [lum(a), lum(b)]; return (Math.max(...l) + 0.05) / (Math.min(...l) + 0.05); };
    const readable = (bg) => contrast(bg, '#ffffff') >= contrast(bg, '#111827') ? '#ffffff' : '#111827';
    const darkenFor = (c, bg, r) => { for (let i = 0; i < 20 && contrast(c, bg) < r; i++) c = mix(c, '#000000', 0.08); return c; };

    function refresh() {
        const v = Object.fromEntries(keys.map((k) => [k, input(k).value]));
        keys.forEach((k) => { input(k).parentNode.querySelector('.ap-hex').textContent = v[k]; });
        const p = document.getElementById('ap-preview');
        const dark = lum(v.sidebar) < 0.35;
        const sideText = dark ? mix(v.sidebar, '#ffffff', 0.75) : mix(v.sidebar, '#000000', 0.75);
        p.querySelector('.ap-side').style.background = v.sidebar;
        p.querySelectorAll('.ap-item').forEach((i) => { i.style.color = sideText; });
        const active = p.querySelector('.ap-active');
        active.style.background = mix(v.sidebar, v.accent, 0.3);
        active.style.color = dark ? '#ffffff' : '#111827';
        active.style.boxShadow = 'inset 3px 0 0 ' + v.highlight;
        p.querySelector('.ap-line').style.background = 'linear-gradient(90deg,' + v.highlight + ',' + v.accent + ')';
        p.querySelector('a').style.color = darkenFor(v.primary, '#ffffff', 4.5);
        const btn = p.querySelector('.ap-btn');
        btn.style.background = v.primary; btn.style.color = readable(v.primary);
        const chip = p.querySelector('.ap-chip');
        chip.style.background = mix(v.accent, '#ffffff', 0.85); chip.style.color = mix(v.accent, '#000000', 0.45);
    }

    function select(k) {
        selected = k;
        keys.forEach((x) => input(x).parentNode.classList.toggle('selected', x === k));
    }

    keys.forEach((k) => {
        input(k).addEventListener('input', refresh);
        input(k).addEventListener('focus', () => select(k));
        input(k).addEventListener('click', () => select(k));
    });
    card.querySelectorAll('.ap-swatch').forEach((s) => s.addEventListener('click', () => { input(selected).value = s.dataset.color; refresh(); }));

    const fromLogo = document.getElementById('ap-from-logo');
    if (fromLogo) fromLogo.addEventListener('click', () => {
        const t = JSON.parse(fromLogo.dataset.theme);
        keys.forEach((k) => { input(k).value = t[k]; });
        refresh();
    });
    document.getElementById('ap-reset').addEventListener('click', () => {
        keys.forEach((k) => { input(k).value = input(k).dataset.default; });
        refresh();
    });

    select('primary');
    refresh();
})();
</script>
<?php $__env->stopPush(); ?>
<?php /**PATH C:\Users\HP\Documents\siges\resources\views/school/_appearance.blade.php ENDPATH**/ ?>