{{-- Plantilla de todos los correos. Tablas y estilos en línea: Outlook y Gmail ignoran buena parte del CSS. --}}
<!doctype html>
<html lang="es" xmlns="http://www.w3.org/1999/xhtml" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="x-apple-disable-message-reformatting">
  <meta name="format-detection" content="telephone=no, date=no, address=no, email=no">
  <meta name="color-scheme" content="light only">
  <meta name="supported-color-schemes" content="light only">
  <title>@yield('title')</title>
  <!--[if mso]><xml><o:OfficeDocumentSettings><o:PixelsPerInch>96</o:PixelsPerInch></o:OfficeDocumentSettings></xml><![endif]-->
  <style>
    body { margin: 0; padding: 0; -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
    table, td { border-collapse: collapse; mso-table-lspace: 0; mso-table-rspace: 0; }
    img { border: 0; line-height: 100%; outline: none; text-decoration: none; -ms-interpolation-mode: bicubic; }
    @media only screen and (max-width: 520px) {
      .m-page { padding: 20px 10px !important; }
      .m-hero { padding: 30px 22px !important; }
      .m-title { font-size: 26px !important; line-height: 32px !important; }
      .m-body { padding: 26px 22px !important; }
      .m-label, .m-value { display: block !important; width: auto !important; text-align: left !important; }
      .m-label { padding: 12px 0 0 !important; border-bottom: 0 !important; }
      .m-value { padding: 2px 0 12px !important; }
      .m-button { width: 100% !important; }
      .m-button a { display: block !important; padding-left: 12px !important; padding-right: 12px !important; }
    }
  </style>
</head>
<body style="margin:0;padding:0;background-color:#e8f0f8;">
  {{-- Lo que se lee junto al asunto en la bandeja de entrada. --}}
  <div style="display:none;max-height:0;max-width:0;overflow:hidden;opacity:0;mso-hide:all;">@yield('preview'){!! str_repeat('&#847;&zwnj;&nbsp;', 60) !!}</div>

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#e8f0f8" style="background-color:#e8f0f8;">
    <tr>
      <td class="m-page" align="center" style="padding:36px 16px;">
        <!--[if mso]><table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0"><tr><td><![endif]-->
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:600px;">
          <tr>
            <td align="center" style="padding:0 0 24px;">
              <img src="https://imaxdgo.com/img/imax-logo1.png" alt="IMAX" width="140" style="display:block;width:140px;height:auto;font-family:Arial,sans-serif;font-size:28px;font-weight:bold;color:#182962;">
            </td>
          </tr>
          <tr>
            <td bgcolor="#ffffff" style="background-color:#ffffff;border-radius:20px;overflow:hidden;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                <tr>
                  <td class="m-hero" align="center" bgcolor="#182962" style="padding:40px 40px;background-color:#182962;background-image:linear-gradient(135deg,#101a45 0%,#182962 50%,#2f86b8 100%);border-radius:20px 20px 0 0;font-family:'Segoe UI',Helvetica,Arial,sans-serif;">
                    <h1 class="m-title" style="margin:0;color:#ffffff;font-size:32px;line-height:38px;font-weight:bold;">@yield('title')</h1>
                    @hasSection('intro')
                    <p style="margin:12px 0 0;color:#d5e6f5;font-size:16px;line-height:25px;">@yield('intro')</p>
                    @endif
                  </td>
                </tr>
                <tr>
                  <td class="m-body" style="padding:36px 40px 40px;font-family:'Segoe UI',Helvetica,Arial,sans-serif;font-size:16px;line-height:26px;color:#46526b;">
                    @yield('content')
                  </td>
                </tr>
              </table>
            </td>
          </tr>
          <tr>
            <td align="center" style="padding:26px 20px 0;font-family:'Segoe UI',Helvetica,Arial,sans-serif;font-size:13px;line-height:20px;color:#566179;">
              <strong style="color:#182962;">IMAX DURANGO</strong><br>
              Soluciones para el diagnóstico dental
            </td>
          </tr>
        </table>
        <!--[if mso]></td></tr></table><![endif]-->
      </td>
    </tr>
  </table>
</body>
</html>
