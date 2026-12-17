<ul>
  @foreach($photos as $photo)
    @if($photo->processing_status === 'clean')
      <li><a class="underline" href="{{ route('operations.attachments.download', ['uuid' => $photo->file_uuid]) }}">
        {{ $photo->category->label() }} · {{ $photo->caption ?: $photo->original_filename }}
      </a></li>
    @endif
  @endforeach
</ul>
