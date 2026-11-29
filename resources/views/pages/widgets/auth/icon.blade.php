{{-- Icone ronde a la couleur d'accent ; $options : icon (classe Bootstrap Icons, ex. bi-shield-lock-fill) --}}
<div class="auth-icon" style="margin-bottom:0;"><i class="bi {{ preg_match('/^bi-[a-z0-9-]+$/', $options['icon']) ? $options['icon'] : 'bi-shield-lock-fill' }}"></i></div>
