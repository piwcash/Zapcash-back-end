<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Zapcash Agent Account</title>
</head>
<body style="margin:0;padding:0;background:#f4f7fb;font-family:Arial,Helvetica,sans-serif;">

<table width="100%" cellpadding="0" cellspacing="0" style="padding:30px;background:#f4f7fb;">
<tr>
<td align="center">

<table width="600" cellpadding="0" cellspacing="0"
       style="background:#ffffff;border-radius:18px;overflow:hidden;">

    <!-- Header -->

    <tr>
        <td align="center"
            style="padding:40px;background:linear-gradient(135deg,#5F46F4,#78DBFA);">

            <h1 style="margin:0;">
                Welcome To Zapcash
            </h1>

        </td>
    </tr>

    <!-- Body -->

    <tr>
        <td style="padding:40px;">

            <h2>
                Hi {{ $data['title'] }},
            </h2>

            <p style="font-size:16px;line-height:28px;color:#555;">
                A agent account has been created for you by your Administrator.
            </p>

            <p style="font-size:16px;line-height:28px;color:#555;">
                Please click on agent panel URL and log in using the credentials below.
            </p>

            <table cellpadding="10" cellspacing="0"
                   style="width:100%;background:#f8f9ff;border:1px solid #e5e7eb;border-radius:8px;">

                <tr>
                    <td width="150">
                        <strong>Email</strong>
                    </td>
                    <td>
                        {{ $data['email'] }}
                    </td>
                </tr>

                <tr>
                    <td>
                        <strong>Password</strong>
                    </td>
                    <td>
                        {{ $data['password'] }}
                    </td>
                </tr>

            </table>


            <!-- Buttons -->

            <table width="100%" cellpadding="0" cellspacing="0" style="margin-top:30px;">
                <tr>

                    <td align="center">

                        <a href="{{ $data['url'] }}"
                           style="background:#34A853;color:#fff;text-decoration:none;padding:14px 25px;border-radius:8px;">
                            Agent Panel Url
                        </a>

                    </td>

                </tr>
            </table>

            <p style="margin-top:30px;font-size:16px;color:#555;">
                If you have any questions, please contact your Administrator.
            </p>

        </td>
    </tr>

    <!-- Footer -->

    <tr>
        <td align="center" style="background:#f7f8ff;padding:25px;">

            <p style="margin:0;color:#777;">
                Thanks,
            </p>

            <p style="margin-top:8px;font-weight:bold;color:#5F46F4;">
                ZapCash Team
            </p>

        </td>
    </tr>

</table>

</td>
</tr>
</table>

</body>
</html>