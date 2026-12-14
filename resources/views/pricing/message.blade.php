@php($messageParts=explode(' / ',(string)$message,2))
<span @if(count($messageParts)===2) data-ar="{{ $messageParts[0] }}" data-en="{{ $messageParts[1] }}" @endif>{{ $messageParts[0] }}</span>
