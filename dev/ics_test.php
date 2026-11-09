<?php
define('CIC_TESTING',1);
require __DIR__.'/../careers-industry-core/inc/ics.php';
$ics = "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nMETHOD:PUBLISH\r\n".
"BEGIN:VEVENT\r\nUID:weekly1\r\nSUMMARY:Busy\r\nDTSTART;TZID=Central Standard Time:20261103T100000\r\nDTEND;TZID=Central Standard Time:20261103T113000\r\nRRULE:FREQ=WEEKLY;UNTIL=20270301T160000Z;INTERVAL=1;BYDAY=TU,TH;WKST=SU\r\nEXDATE;TZID=Central Standard Time:20261112T100000\r\nX-MICROSOFT-CDO-BUSYSTATUS:BUSY\r\nEND:VEVENT\r\n".
"BEGIN:VEVENT\r\nUID:weekly1\r\nRECURRENCE-ID;TZID=Central Standard Time:20261117T100000\r\nSUMMARY:Busy\r\nDTSTART;TZID=Central Standard Time:20261117T140000\r\nDTEND;TZID=Central Standard Time:20261117T150000\r\nX-MICROSOFT-CDO-BUSYSTATUS:TENTATIVE\r\nEND:VEVENT\r\n".
"BEGIN:VEVENT\r\nUID:free1\r\nSUMMARY:Free\r\nDTSTART;TZID=Central Standard Time:20261110T090000\r\nDTEND;TZID=Central Standard Time:20261110T093000\r\nTRANSP:TRANSPARENT\r\nX-MICROSOFT-CDO-BUSYSTATUS:FREE\r\nEND:VEVENT\r\n".
"BEGIN:VEVENT\r\nUID:allday\r\nSUMMARY:Away\r\nDTSTART;VALUE=DATE:20261126\r\nDTEND;VALUE=DATE:20261128\r\nX-MICROSOFT-CDO-BUSYSTATUS:OOF\r\nEND:VEVENT\r\n".
"BEGIN:VEVENT\r\nUID:monthly\r\nSUMMARY:Busy\r\nDTSTART:20260901T150000Z\r\nDTEND:20260901T160000Z\r\nRRULE:FREQ=MONTHLY;BYDAY=1TU;COUNT=6\r\nEND:VEVENT\r\n".
"BEGIN:VEVENT\r\nUID:dst\r\nSUMMARY:Busy\r\nDTSTART;TZID=Central Standard Time:20261026T090000\r\nDTEND;TZID=Central Standard Time:20261026T100000\r\nRRULE:FREQ=DAILY;COUNT=10\r\nEND:VEVENT\r\n".
"END:VCALENDAR\r\n";
$ev = cic_ics_parse($ics);
echo count($ev)," events parsed\n";
$tz = new DateTimeZone('America/Chicago');
$from = (new DateTime('2026-11-02 00:00',$tz))->getTimestamp(); $to = (new DateTime('2026-12-07 00:00',$tz))->getTimestamp();
foreach (cic_ics_expand($ev,$from,$to) as $o) echo $o['uid'],"\t",(new DateTime('@'.$o['start']))->setTimezone($tz)->format('D Y-m-d H:i'),"–",(new DateTime('@'.$o['end']))->setTimezone($tz)->format('H:i'),"\t",$o['busy'],"\n";
