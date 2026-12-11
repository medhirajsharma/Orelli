@php
  $isCorporate = $inquiry->type === 'corporate';
  $rows = $isCorporate
    ? [
        'Company' => $inquiry->company,
        'Email' => $inquiry->email,
        'Phone' => $inquiry->phone,
        'Monthly requirement' => $inquiry->monthly_requirement,
      ]
    : [
        'Name' => $inquiry->name,
        'Phone' => $inquiry->phone,
        'Email' => $inquiry->email,
      ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><title>{{ $isCorporate ? 'Corporate quote request' : 'New website inquiry' }}</title></head>
<body style="margin:0;padding:24px;background:#F5F7F3;font-family:Arial,Helvetica,sans-serif;color:#11221A;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;margin:0 auto;background:#ffffff;border:1px solid #E2E8E4;border-radius:12px;">
    <tr>
      <td style="padding:20px 24px;background:#154734;border-radius:12px 12px 0 0;color:#ffffff;">
        <div style="font-size:12px;letter-spacing:1px;text-transform:uppercase;opacity:.8;">{{ $isCorporate ? 'Corporate quote request' : 'New website inquiry' }}</div>
        <div style="font-size:20px;font-weight:bold;margin-top:4px;">Ticket {{ $inquiry->ticket_no }}</div>
      </td>
    </tr>
    <tr>
      <td style="padding:20px 24px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;">
          @foreach($rows as $label => $value)
          <tr>
            <td style="padding:6px 0;width:170px;color:#5B6B62;vertical-align:top;">{{ $label }}</td>
            <td style="padding:6px 0;font-weight:bold;">
              @if($label === 'Email' && $value)
                <a href="mailto:{{ $value }}" style="color:#154734;">{{ $value }}</a>
              @elseif($label === 'Phone' && $value)
                <a href="tel:{{ preg_replace('/[^\d+]/', '', (string) $value) }}" style="color:#154734;">{{ $value }}</a>
              @else
                {{ $value ?: '—' }}
              @endif
            </td>
          </tr>
          @endforeach
        </table>

        @if(! $isCorporate)
        <div style="margin-top:16px;font-size:13px;color:#5B6B62;">Reason for contacting</div>
        <div style="margin-top:6px;padding:14px;background:#F5F7F3;border-radius:8px;font-size:14px;line-height:1.55;white-space:pre-line;">{{ $inquiry->message }}</div>
        @endif

        <p style="margin-top:20px;font-size:13px;color:#5B6B62;">
          Reply to this email to answer the customer directly.
          Received {{ optional($inquiry->created_at)->timezone('Asia/Kolkata')->format('d M Y, h:i A') }} IST.
        </p>
        <p style="margin-top:12px;">
          <a href="{{ $adminUrl }}" style="display:inline-block;background:#154734;color:#ffffff;text-decoration:none;font-weight:bold;font-size:13px;padding:10px 18px;border-radius:999px;">Open in Admin</a>
        </p>
      </td>
    </tr>
  </table>
</body>
</html>
