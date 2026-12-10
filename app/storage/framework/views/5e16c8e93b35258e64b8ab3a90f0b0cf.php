<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'columnSpan' => [],
    'columnStart' => [],
    'height' => null,
    'loadingPlaceholder' => null,
    'loadingLabel' => null,
]));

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

foreach (array_filter(([
    'columnSpan' => [],
    'columnStart' => [],
    'height' => null,
    'loadingPlaceholder' => null,
    'loadingLabel' => null,
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<?php
    use Filament\Support\View\ComponentAttributeBag;
?>

<div
    role="status"
    aria-busy="true"
    <?php echo e(($attributes ?? new ComponentAttributeBag)
            ->gridColumn($columnSpan, $columnStart)
            ->class(['fi-section fi-loading-section'])
            ->style(['height: ' . e($height ?? '8rem')])); ?>

>
    <span class="fi-sr-only">
        <?php echo e($loadingLabel ?? __('filament::loading.label')); ?>

    </span>

    <div aria-hidden="true" class="fi-loading-placeholder-content">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($loadingPlaceholder !== null): ?>
            <?php echo e($loadingPlaceholder); ?>

        <?php else: ?>
            <?php if (isset($component)) { $__componentOriginal64c47b211e002482f42f647d6711be25 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal64c47b211e002482f42f647d6711be25 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'filament::components.loading-placeholder','data' => ['loadingLabel' => $loadingLabel]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('filament::loading-placeholder'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['loading-label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($loadingLabel)]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal64c47b211e002482f42f647d6711be25)): ?>
<?php $attributes = $__attributesOriginal64c47b211e002482f42f647d6711be25; ?>
<?php unset($__attributesOriginal64c47b211e002482f42f647d6711be25); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal64c47b211e002482f42f647d6711be25)): ?>
<?php $component = $__componentOriginal64c47b211e002482f42f647d6711be25; ?>
<?php unset($__componentOriginal64c47b211e002482f42f647d6711be25); ?>
<?php endif; ?>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </div>
</div>
<?php /**PATH /app/vendor/filament/support/resources/views/components/loading-section.blade.php ENDPATH**/ ?>