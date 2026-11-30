@props(['progress' => false, 'integration' => false, 'fillId' => null])
<div @class(['admin-banner-line', 'admin-banner-line--progress' => $progress, 'admin-banner-line--integration' => $integration]) aria-hidden="true">
  <span class="admin-banner-line__fill" @if($fillId) id="{{ $fillId }}" @endif></span>
</div>
