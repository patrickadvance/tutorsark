<x-mail::message>
# Congratulations, {{ $applicantName }}!

We are delighted to inform you that **{{ $schoolName }}** has reviewed your admission
application and is pleased to offer you a place for the **{{ $sessionName }}** academic session.

### Your Admission Details

<x-mail::table>
| | |
|:---|:---|
| **Admission No.** | {{ $admissionNumber }} |
| **Reference Code** | {{ $referenceCode }} |
| **Class** | {{ $className }} |
| **Academic Session** | {{ $sessionName }} |
</x-mail::table>

@if ($deadlineBanner)
{!! $deadlineBanner !!}
@endif

@if ($notes)
### Message from the School

{{ $notes }}
@endif

@if ($respondUrl)
Use the button below to **accept or decline** this offer. Your place will only be confirmed once you accept.

<x-mail::button :url="$respondUrl">
Respond to Admission Offer
</x-mail::button>
@endif

@if (count($contactLines))
### Need Help?

Contact **{{ $schoolName }}** directly:

{!! implode(' &nbsp;·&nbsp; ', $contactLines) !!}
@else
If you have any questions, please contact the school directly.
@endif

**Best regards,**<br>
{{ $schoolName }}
</x-mail::message>
