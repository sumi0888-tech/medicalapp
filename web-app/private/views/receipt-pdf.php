<?php
// Small dependency-free PDF generator for printable ASCII receipt data.
// For names in other scripts, use the browser's Unicode-aware print-to-PDF.
function receiptPdfSupports(array $rows): bool {
    foreach($rows as $row)foreach($row as $value)if(!preg_match('/^[ -~]*$/D',(string)$value))return false;
    return true;
}
function receiptPdf(array $rows,string $amount,string $status,bool $test): string {
    if(!receiptPdfSupports($rows)||!receiptPdfSupports([[$amount,$status]]))throw new InvalidArgumentException('Use browser PDF printing for this receipt.');
    $content='';
    $text=function(float $x,float $y,string $value,int $size=11,bool $bold=false,string $color='0.11 0.21 0.25')use(&$content){
        $escaped=str_replace(['\\','(',')'],['\\\\','\\(','\\)'],$value);
        $font=$bold?'F2':'F1';
        $content.="$color rg BT /$font $size Tf 1 0 0 1 $x $y Tm ($escaped) Tj ET\n";
    };
    $rect=function(float $x,float $y,float $w,float $h,string $color)use(&$content){$content.="$color rg $x $y $w $h re f\n";};
    $rule=function(float $x,float $y,float $x2)use(&$content){$content.="0.85 0.90 0.91 RG 0.7 w $x $y m $x2 $y l S\n";};
    $rect(0,830,595,12,'0.05 0.56 0.53');
    $logoPath=__DIR__.'/../../public/images/logo-receipt.jpg';
    $logo=is_readable($logoPath)?file_get_contents($logoPath):false;
    $size=$logo!==false?getimagesizefromstring($logo):false;
    if(!$size||$size[2]!==IMAGETYPE_JPEG||($size['channels']??0)!==3)throw new InvalidArgumentException('Use browser PDF printing for this receipt.');
    $content.="q 46 0 0 46 36 750 cm /ClinicLogo Do Q\n";
    $text(88,777,'ANUJ NURSING HOME',22,true);$text(88,757,'Pilibhit, Uttar Pradesh',11,false,'0.31 0.40 0.44');
    $rule(36,739,559);
    $text(36,704,$amount==='INR 0.00'?'Follow-up confirmation':'Payment receipt',24,true);
    if($test)$text(36,681,'DEVELOPMENT / SYNTHETIC PAYMENT - NOT A VALID PAYMENT DOCUMENT',9,true,'0.65 0.28 0.08');
    $rect(36,595,523,67,'0.91 0.97 0.96');
    $text(51,640,'Recorded consultation amount',11,false,'0.20 0.40 0.39');$text(51,612,$amount,21,true);
    $text(350,641,'Payment status',10,false,'0.20 0.40 0.39');$text(350,619,$status,14,true);
    $y=567;
    foreach($rows as [$label,$value]){
        $lines=explode("\n",wordwrap($value,32,"\n",true));
        $text(36,$y,$label,10,false,'0.31 0.40 0.44');
        foreach($lines as $line){$text(200,$y,$line,11,true);$y-=15;}
        $y-=3;$rule(36,$y,559);$y-=17;
    }
    // Long or nonstandard data goes through Unicode-aware browser printing rather than being truncated.
    if($y<82)throw new InvalidArgumentException('Use browser PDF printing for this receipt.');
    $text(36,65,'Computer-generated receipt. Retain the booking and payment references.',10,false,'0.31 0.40 0.44');
    $text(36,49,'Appointment and clinic token status may be updated separately.',10,false,'0.31 0.40 0.44');
    $objects=[
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> /XObject << /ClinicLogo 7 0 R >> >> /Contents 6 0 R >>',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>',
        '<< /Length '.strlen($content)." >>\nstream\n".$content."endstream",
        '<< /Type /XObject /Subtype /Image /Width '.$size[0].' /Height '.$size[1].' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length '.strlen($logo)." >>\nstream\n".$logo."\nendstream",
    ];
    $pdf="%PDF-1.4\n";$offsets=[0];
    foreach($objects as $i=>$object){$offsets[]=strlen($pdf);$pdf.=($i+1)." 0 obj\n".$object."\nendobj\n";}
    $xref=strlen($pdf);$pdf.="xref\n0 ".count($offsets)."\n0000000000 65535 f \n";
    foreach(array_slice($offsets,1) as $offset)$pdf.=sprintf("%010d 00000 n \n",$offset);
    return $pdf."trailer\n<< /Size ".count($offsets)." /Root 1 0 R >>\nstartxref\n$xref\n%%EOF\n";
}
