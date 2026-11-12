<?php if (isset($component)) { $__componentOriginaledca418180d3fbce3c5b29b5ac5de169 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginaledca418180d3fbce3c5b29b5ac5de169 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'f4ac99e09542ff494432bc959d4fee61::auth.split','data' => ['title' => $title ?? null]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('layouts::auth.split'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($title ?? null)]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

    <?php echo e($slot); ?>

 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginaledca418180d3fbce3c5b29b5ac5de169)): ?>
<?php $attributes = $__attributesOriginaledca418180d3fbce3c5b29b5ac5de169; ?>
<?php unset($__attributesOriginaledca418180d3fbce3c5b29b5ac5de169); ?>
<?php endif; ?>
<?php if (isset($__componentOriginaledca418180d3fbce3c5b29b5ac5de169)): ?>
<?php $component = $__componentOriginaledca418180d3fbce3c5b29b5ac5de169; ?>
<?php unset($__componentOriginaledca418180d3fbce3c5b29b5ac5de169); ?>
<?php endif; ?><?php /**PATH /var/www/opsis/resources/views/layouts/auth.blade.php ENDPATH**/ ?>