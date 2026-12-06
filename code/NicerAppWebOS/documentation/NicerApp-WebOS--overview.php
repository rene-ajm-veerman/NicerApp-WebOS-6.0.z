<?php
    global $naWebOS;
    require_once ($naWebOS->domainPath.'/domainConfig/pageHeader.php');
?>
<script type="text/javascript">
na.site.globals.app = { "/docs" : { "page" : "productOverview" }};
</script>

    <style>
        p {
            display : block;
        }
    </style>

    <h1 class="contentSectionTitle2">What is NicerApp WebOS?</h1><br/><br/><br/>

    <p class="backdropped">
    NicerApp WebOS is a CMS (Content Management System) and web-apps platform that embraces the latest web technologies to provide beautiful new views of your data and files, uses very few computer resources and minimal bandwidth, and avoids all complicated programming methods where-ever possible (especially in it's core code).<br/>
    Page owners and end-users can select any tiled or photo backgrounds, and even HD, 4K or 8K video backgrounds (courtesy of <a href="https://youtube.com" target="myThanksToYoutube" class="noPushState">YouTube.com</a>) to the content or apps.<br/>
    </p>

    <p class="backdropped"><b>Theme settings</b> be selected by registered users, by hovering over the top-left part of any window and clicking on the painters palette icon that then appears.</p>

    <p class="backdropped">
    NicerApp WebOS is hardened against a lot of user input attacks and abuse of business logic attacks, but i cannot guarantee at the moment that i've blocked all the possible attack vectors. There are MANY of these.<br/>
    </p>


    <div style="height:2000px">
    <div class="naFrontpage_headerText naFrontpage_headerText_intro" style="float:left">
    <p>
    Discover an open-source CMS and WebOS that lets you create stunning apps over dynamic backgrounds.<br/>
    Perfect for all ages to learn, play, and innovate with!<br/>
    </p>
    <p>
    Project status : <span id="siteLastModified"></span>.
    </p>
    <p style="padding:8px;border-radius:5px;margin-block-start:0;margin-block-end:0;margin-inline-start:0;margin-inline-end:0;">
    Opensourced as <a href="https://github.com/rene-ajm-veerman/nicerApp-WebOS-6.0.z" class="nomod noPushState" target="naGithub">v6.0.z on Github.com</a>,
and available as <a href="https://nicer.app/downloads" class="nomod noPushState" target="naDownload">full package here</a>,<br/>
</p>

<iframe src="https://nicer.app/NicerAppWebOS/scripts.install/flowchart.html" style="border:none;width:700px;height:1500px;overflow:hidden;"></iframe>

<!--        <p><a href="https://said.by/view/eyJcL05pY2VyQXBwV2ViT1NcL2FwcHNcL05pY2VyQXBwV2ViT1NcL2NvbnRlbnQtbWFuYWdlbWVudC1zeXN0ZW1zXC9OaWNlckFwcFdlYk9TIjp7ImNtc1ZpZXdNZWRpYSI6eyJjb2RlUGF0aCI6IlwvdmFyXC93d3dcL25pY2VyLmFwcC01LjEwLnpcL2RvbWFpbnNcL3NhaWQuYnlcL3NpdGVEYXRhXC9zYWlkLmJ5XC9Vc2Vyc1wvUmVuZSBBSk0gVmVlcm1hblwvTWVkaWEgQWxidW1zXC9OZXciLCJmaWxlbmFtZSI6IlNjcmVlbnNob3RfMjAyNjA2MTJfMjAxMjQwLnBuZyJ9fX0" class="nomod noPushState" target="naScreenshots-20260623-1016CET-AMS">Screenshot</a> <a href="https://said.by/Rene-AJM-Veerman/about/NicerApp" class="nomod noPushState" target="naScreenshots-collection">collection</a> of <a class="nomod noPushState" target="naDiary-20260623-1008CET-AMS" href="https://nicer.app/view/eyJhaWQiOjAsImZkcyI6NTcxMjAwLCJycCI6IlwvMjAyNiBCZXN0XC8ifQ?idxStart=0&pw=alwaysXMASzzz">this</a>.</p>-->
<p style="padding:8px;border-radius:5px;margin-block-start:0;margin-block-end:0;margin-inline-start:0;margin-inline-end:0;">
Bug-reports as well as legal inquiries may be sent to <a href="mailto:rene.veerman.netherlands@gmail.com">rene.veerman.netherlands@gmail.com</a>.
</p>
</div>

<div class="naFrontpage_headerText naFrontpage_headerText_maintenance" style="float:right">
<p class="backdropped">
2026-Nov-23rd, 03:40CET
</p>
<p class="backdropped">
These webservers are in the process of undergoing a major version upgrade of the database business logic code as well as other base layers. This upgrade is now nearly complete.
</p>
<p class="backdropped">
During 2026, before Dec 1st, I will finalize this v6 release. During 2027, another complete rewrite of most of the serverside and clientside code is due, and the first versions of <a href="https://nicer.app/NicerAppWebOS/businessLogic/vividUserInterface/v8.y.z/demo.byGrok.desktop3D.v2.1.0.php" class="nomod noPushState" target="naDesktop3D">a fully 3D desktop</a> will be made.
</p>
<p class="backdropped">
In addition, the <a href="https://github.com/rene-ajm-veerman/NicerApp-WebOS-6.y.z/blob/main/code/NicerAppWebOS/scripts.maintenance/dump_by_prefix.php" class="nomod noPushState" target="ghDumpScript">PHP database backup-to-filesystem scripts</a> have been written now (yes, there is a <a href="https://github.com/rene-ajm-veerman/NicerApp-WebOS-6.y.z/blob/main/code/NicerAppWebOS/scripts.maintenance/restore_by_prefix.php" class="nomod noPushState" target="ghRestoreScript">restore script</a> too), and put on 10-minute intervals of execution into folders which automatically get backed up whenever i update my sourcecode backups. The backups are saved on disk for N days.
</p>
</div>
</div>

