New {{ $enquiry->type === 'admission' ? 'admission enquiry' : 'message' }} from the school website

Name: {{ $enquiry->name }}
Phone: {{ $enquiry->phone }}
@if ($enquiry->email)
Email: {{ $enquiry->email }}
@endif
@if ($enquiry->type === 'admission')
Child: {{ $enquiry->child_name }}
Class sought: {{ $enquiry->class_sought }}
@endif

{{ $enquiry->message }}

Open it in the portal: {{ route('admin.enquiries.index') }}
