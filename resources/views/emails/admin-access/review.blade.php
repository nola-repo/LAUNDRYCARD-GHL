<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;background:#f1f0f2;color:#242226;font-family:Arial,Helvetica,sans-serif;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f1f0f2;padding:32px 14px;">
    <tr><td align="center"><table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;background:#fffefe;border:1px solid #dedbe0;border-radius:16px;">
      <tr><td style="padding:28px 32px 32px;">
        <p style="margin:0 0 16px;color:#77737a;font-size:11px;font-weight:bold;letter-spacing:1.4px;text-transform:uppercase;">LaundryCard · Admin review</p>
        <h1 style="margin:0 0 12px;color:#242226;font-size:25px;line-height:1.25;">A request is waiting</h1>
        <p style="margin:0 0 18px;color:#514e54;font-size:15px;line-height:1.65;"><strong>{{ $accessRequest->name }}</strong> confirmed {{ $accessRequest->email }} and is requesting administrator access.</p>
        @if($accessRequest->reason)
          <div style="margin:0 0 24px;padding:16px;border-left:3px solid #e21b41;background:#fff1f4;color:#514e54;font-size:14px;line-height:1.6;">{{ $accessRequest->reason }}</div>
        @endif
        <p style="margin:0 0 24px;"><a href="{{ route('admin.access-requests.show', $accessRequest) }}" style="display:inline-block;padding:14px 20px;border-radius:10px;background:#e21b41;color:#fff;text-decoration:none;font-size:14px;font-weight:bold;">Review request</a></p>
        <p style="margin:0;color:#77737a;font-size:12px;line-height:1.6;">Sign in as the super administrator to approve or decline. This email does not grant access.</p>
      </td></tr>
    </table></td></tr>
  </table>
</body>
</html>
