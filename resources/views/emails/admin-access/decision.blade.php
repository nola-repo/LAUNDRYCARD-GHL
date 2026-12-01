<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;background:#f1f0f2;color:#242226;font-family:Arial,Helvetica,sans-serif;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f1f0f2;padding:32px 14px;">
    <tr><td align="center"><table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;background:#fffefe;border:1px solid #dedbe0;border-radius:16px;">
      <tr><td style="padding:28px 32px 32px;">
        <p style="margin:0 0 16px;color:#77737a;font-size:11px;font-weight:bold;letter-spacing:1.4px;text-transform:uppercase;">LaundryCard · Admin access</p>
        @if($approved)
          <h1 style="margin:0 0 12px;color:#242226;font-size:25px;line-height:1.25;">Your request was approved</h1>
          <p style="margin:0 0 24px;color:#514e54;font-size:15px;line-height:1.65;">Hi {{ $accessRequest->name }}, an administrator approved your request.</p>
          @if($setupUrl)
            <p style="margin:0 0 16px;color:#514e54;font-size:15px;line-height:1.65;">Set a password to activate your account. This one-time link expires in 24 hours.</p>
            <p style="margin:0 0 24px;"><a href="{{ $setupUrl }}" style="display:inline-block;padding:14px 20px;border-radius:10px;background:#e21b41;color:#fff;text-decoration:none;font-size:14px;font-weight:bold;">Set your password</a></p>
            <p style="margin:0 0 24px;color:#77737a;font-size:12px;line-height:1.6;">If the link expires, contact an administrator and ask them to resend your setup email. The link is for you only; don’t forward it.</p>
          @elseif($existingAccount)
            <p style="margin:0 0 24px;color:#514e54;font-size:15px;line-height:1.65;">Your account is ready. Sign in with your existing email and password.</p>
          @endif
          <p style="margin:0;color:#77737a;font-size:12px;line-height:1.6;">LaundryCard will never email you a password.</p>
        @else
          <h1 style="margin:0 0 12px;color:#242226;font-size:25px;line-height:1.25;">Your request was not approved</h1>
          <p style="margin:0 0 16px;color:#514e54;font-size:15px;line-height:1.65;">Hi {{ $accessRequest->name }}, an administrator reviewed your request and did not approve it at this time.</p>
          @if($accessRequest->decision_note)
            <div style="margin:0 0 20px;padding:16px;border-left:3px solid #77737a;background:#f1f0f2;color:#514e54;font-size:14px;line-height:1.6;">{{ $accessRequest->decision_note }}</div>
          @endif
          <p style="margin:0;color:#77737a;font-size:13px;line-height:1.6;">If you think this was a mistake, contact your LaundryCard administrator.</p>
        @endif
      </td></tr>
    </table></td></tr>
  </table>
</body>
</html>
