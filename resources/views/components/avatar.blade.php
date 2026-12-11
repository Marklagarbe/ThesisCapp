@props(['user', 'lg' => false])
<span class="avatar {{ $lg ? 'lg' : '' }}" title="{{ $user->name ?? '' }}">@if ($user?->profile_photo_path)<img src="{{ route('users.profile-photo', $user) }}" alt="" loading="lazy">@else{{ $user ? $user->initials() : '?' }}@endif</span>
