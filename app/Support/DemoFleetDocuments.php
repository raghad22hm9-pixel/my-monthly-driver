<?php

namespace App\Support;

/** Clearly marked sample documents and illustrations; never official credentials. */
class DemoFleetDocuments
{
    public static function pdf(string $title,array $lines): string
    {
        $escape=fn($s)=>str_replace(['\\','(',')'],['\\\\','\\(','\\)'],preg_replace('/[^\x20-\x7E]/','?',(string)$s));
        $content="0.8 0.1 0.1 rg BT /F1 25 Tf 45 740 Td (DEMO / SAMPLE ONLY) Tj ET\n";
        $content.="0.06 0.2 0.35 rg BT /F1 18 Tf 45 695 Td (".$escape($title).") Tj ET\n";
        $y=650;
        foreach(array_merge($lines,['','Not an official identity, licence or registration document.','Not valid for driving, identification, insurance or road use.','Created only for local My Monthly Driver application testing.']) as $line){
            $content.="BT /F1 11 Tf 45 $y Td (".$escape($line).") Tj ET\n";$y-=25;
        }
        $objects=['<< /Type /Catalog /Pages 2 0 R >>','<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R >>',
            '<< /Length '.strlen($content)." >>\nstream\n".$content.'endstream',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>'];
        $pdf="%PDF-1.4\n";$offsets=[0];
        foreach($objects as $i=>$obj){$offsets[]=strlen($pdf);$pdf.=($i+1)." 0 obj\n".$obj."\nendobj\n";}
        $xref=strlen($pdf);$pdf.="xref\n0 6\n0000000000 65535 f \n";
        foreach(array_slice($offsets,1) as $offset)$pdf.=sprintf("%010d 00000 n \n",$offset);
        return $pdf."trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n".$xref."\n%%EOF\n";
    }

    public static function illustration(bool $vehicle=false): string
    {
        $w=320;$h=200;$raw='';
        $letters=['D'=>['11110','10001','10001','10001','10001','10001','11110'],
            'E'=>['11111','10000','10000','11110','10000','10000','11111'],
            'M'=>['10001','11011','10101','10101','10001','10001','10001'],
            'O'=>['01110','10001','10001','10001','10001','10001','01110']];
        for($y=0;$y<$h;$y++){$raw.="\0";
            for($x=0;$x<$w;$x++){
                $color=[234,243,248];
                if($vehicle){
                    if($x>=65&&$x<=255&&$y>=67&&$y<=134)$color=[35,143,151];
                    if($x>=78&&$x<=240&&$y>=80&&$y<=110)$color=[190,222,237];
                    if(($x-105)**2+($y-140)**2<225||($x-225)**2+($y-140)**2<225)$color=[23,55,87];
                }else{
                    if(($x-160)**2+($y-65)**2<900||(($x-160)**2/4900+($y-150)**2/3600<1&&$y>102&&$y<164))$color=[45,83,117];
                }
                if($y>=172&&$y<193&&$x>=125&&$x<197){$ci=intdiv($x-125,18);$cx=intdiv(($x-125)%18,3);$cy=intdiv($y-172,3);
                    if($ci<4&&$cx<5&&$letters['DEMO'[$ci]][$cy][$cx]==='1')$color=[19,94,107];}
                $raw.=chr($color[0]).chr($color[1]).chr($color[2]);
            }
        }
        $chunk=fn($type,$data)=>pack('N',strlen($data)).$type.$data.pack('N',crc32($type.$data));
        return "\x89PNG\r\n\x1a\n".$chunk('IHDR',pack('NNCCCCC',$w,$h,8,2,0,0,0))
            .$chunk('tEXt',"Description\0DEMO illustration, not a photograph").$chunk('IDAT',gzcompress($raw)).$chunk('IEND','');
    }
}
