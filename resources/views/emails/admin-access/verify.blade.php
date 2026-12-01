<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;background:#f1f0f2;color:#242226;font-family:Arial,Helvetica,sans-serif;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f1f0f2;padding:32px 14px;">
    <tr><td align="center">
      <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;background:#fffefe;border:1px solid #dedbe0;border-radius:16px;overflow:hidden;">
        <tr><td style="padding:28px 32px 0;color:#77737a;font-size:11px;font-weight:bold;letter-spacing:1.4px;text-transform:uppercase;">LaundryCard · Admin access</td></tr>
        <tr><td style="padding:14px 32px 32px;">
          <h1 style="margin:0 0 12px;color:#242226;font-size:25px;line-height:1.25;">Confirm your email</h1>
          <p style="margin:0 0 12px;color:#514e54;font-size:15px;line-height:1.65;">Hi {{ $accessRequest->name }}, confirm this address so your admin access request can go to the review queue.</p>
          <p style="margin:0 0 24px;color:#514e54;font-size:15px;line-height:1.65;">This link expires in one hour. Confirming your email does not grant access; an administrator still needs to review your request.</p>
          <p style="margin:0 0 24px;"><a href="{{ route('admin-access.verify', ['token' => $token]) }}" style="display:inline-block;padding:14px 20px;border-radius:10px;background:#e21b41;color:#fff;text-decoration:none;font-size:14px;font-weight:bold;">Confirm email address</a></p>
          <p style="margin:0;color:#77737a;font-size:12px;line-height:1.6;">If the button does not open, copy this link into your browser:<br><a href="{{ route('admin-access.verify', ['token' => $token]) }}" style="color:#c11028;overflow-wrap:anywhere;">{{ route('admin-access.verify', ['token' => $token]) }}</a></p>
          <p style="margin:22px 0 0;color:#77737a;font-size:12px;line-height:1.6;">If you did not request access, you can ignore this email. No password is requested or included.</p>
        </td></tr>
      </table>
    </td></tr>
  </table>
</body>
</html>
