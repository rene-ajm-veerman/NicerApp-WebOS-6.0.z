                                                                                                                                                                                                                                                                <?php
    require_once(dirname(__FILE__).'/../NicerAppWebOS/boot.php');
    global $naWebOS;
    global $naURLs;
    require_once(dirname(__FILE__).'/../NicerAppWebOS/businessLogic/vividUserInterface/v5.y.z/photoAlbum/4.0.0/functions.php');
    //$src = $naWebOS->codePath.'/../../domains/'.$naWebOS->domainFolder.'/domainConfig/pageHeader.php'; echo $src; var_dump(file_exists($src)); exit();
    require_once ($naWebOS->domainPath.'/domainConfig/pageHeader.php');
?>
    <script type="text/javascript">
        //delete na.site.settings.current.app;
        //na.m.waitForCondition ('frontPage.dialog.siteContent.php : desktopIdle?', na.m.desktopIdle, function() {
            //na.d.s.visibleDivs.push('#siteToolbarLeft');
            //na.d.s.visibleDivs.push('#siteToolbarRight');
            //na.d.s.visibleDivs.push('#siteToolbarTop');
            //na.desktop.resize();
       // }, 100);
       na.site.globals.app = {
           "/" : { "page" : "index" }
       };
        $(document).ready(function() {
            na.d.s.visibleDivs = arrayRemove (na.d.s.visibleDivs, '#siteToolbarLeft');
            na.d.s.visibleDivs = arrayRemove (na.d.s.visibleDivs, '#siteToolbarRight');
            na.d.s.visibleDivs = arrayRemove (na.d.s.visibleDivs, '#siteToolbarThemeEditor');
            na.d.s.visibleDivs = arrayRemove (na.d.s.visibleDivs, '#siteToolbarTop');
        });
    </script>




    <h1 class="contentSectionTitle1">Free apps offered :</h1>

    <h1 id="h3_news" class="contentSectionTitle1">News</h1>
    <ul class="index" style="margin-block-end:33px;">
        <li><a href="<?php echo $naURLs['newsHeadlines_englishNews'];?>" class="contentSectionTitle3_a">English News</a></li>
        <li><a href="<?php echo $naURLs['newsHeadlines_englishNews_worldHeadlines'];?>" class="contentSectionTitle3_a">English News : World Headlines only</a></li>
        <li><a href="/business-news" class="contentSectionTitle3_a">English Business News</a></li>
        <li><a href="<?php echo $naURLs['newsHeadlines_nederlandsNieuws'];?>" class="contentSectionTitle3_a">Nederlands Nieuws</a></li>
        <li><a href="<?php echo $naURLs['newsHeadlines_nederlandsNieuws_wereldNieuws'];?>" class="contentSectionTitle3_a">Nederlands Nieuws : Internationale Headlines</a></li>
        <li><a href="/actualit%C3%A9s-fran%C3%A7aises" class="contentSectionTitle3_a">Actualités françaises</a></li>
        <li><a href="<?php echo $naURLs['newsHeadlines_deutscheNachrichten'];?>" class="contentSectionTitle3_a">Deutsche Nachrichten</a></li>
        <li><a href="<?php echo $naURLs['newsHeadlines_arabic'];?>" class="contentSectionTitle3_a">Arabic Business News (in English)</a></li>
    </ul>
    
    <h1 class="contentSectionTitle1">Encyclopedias</h1>
    <ul>
        <li><a href="/wiki/frontpage" class="contentSectionTitle3_a">Wikipedia.org</a></li>
        <li><a href="/grokipedia" class="contentSectionTitle3_a">Grokipedia</a></li>
    </ul>


    <?php
    global $naLAN;
    if (true || $naLAN) {
    ?>
    <?php
    }
    ?>
    <h1 class="contentSectionTitle1">Music</h1>
    <h2 class="contentSectionTitle2" style="margin-left:50px;"><a href="https://zoned.at/xmas" class="contentSectionTitle2_a nomod noPushState" target="mDJF">DJ Firesnake aka Rene AJM Veerman</a> (and 1TB more of music)</h2>
    <h2 class="contentSectionTitle2" style="margin-left:50px;"><a href="https://nicer.app/3d" class="contentSectionTitle2_a nomod noPushState" target="m3D">1TB (300 days) worth of music in a 3D interface</a><br/>(C) 2026 Rene AJM Veerman, Grok.com, Google.com AI mode Gemini and Claude.AI/chat</h2>
    <h2 class="contentSectionTitle2" style="margin-left:50px;"><a href="https://nicer.app/mix/Claude.ai-slash-chat/Spectral%20Mixer%20(2).html" class="contentSectionTitle2_a">Music mixing app</a> (local files to local output file).</h2>

    <h1 class="contentSectionTitle1">Assorted apps</h1>
    <h2 class="contentSectionTitle2" style="margin-left:50px;"><a href="https://said.by" class="contentSectionTitle2_a nomod noPushState" target="_new">Social Media features (on said.by)</a></h2>

    <h2 class="contentSectionTitle2" style="margin-left:50px;"><a href="https://zoned.at" target="zonedAt" class="contentSectionTitle2_a">URL redirection (on https://zoned.at)</a></h2>

    <h2 class="contentSectionTitle2" style="margin-left:50px;"><a href="/logs" class="contentSectionTitle2_a">View logs</a></h2>



    <p class="backdropped" style="margin-left:50px"><a href="https://nicer.app/warViewers" class="nomod noPushState" target="naWS">War Simulator</a>.<br/>
    <a href="https://grok.com/share/c2hhcmQtMw_7b338c5a-f1af-4b4f-bc8c-f5a732f37fb8" class="nomod noPushState" target="grokWarSimulatorChat">Functional specifications</a>.
    </p>
    <p class="backdropped" style="margin-left:50px"><a href="https://zoned.at/vs" class="nomod noPushState" target="naVS">Voices Synthesizer</a>.<br/>
    See also <a href="https://github.com/debpalash/VoiceStudio/discussions/2760" class="nomod noPushState" target="naVSgh">here (github)</a>, <a href="https://grok.com/share/c2hhcmQtMw_aff8e0df-065c-4186-ab4e-18bf992450e4" class="nomod noPushState" target="naVSgrok">here (Grok)</a>, and <a href="https://x.com/ReneVeerman1977/status/2109419966298554811" class="nomod noPushState" target="naVSx">here (X)</a>.
    </p>

    <p class="backdropped" style="margin-left:50px">Yields calculated in real time now for <a href="https://nicer.app/fusion/Grok-by-xai-and-Elon-Musk/tokamak-yields-v2.1.1.html" class="nomod noPushState" target="groksTokamak">nuclear fusion power plant designs</a>! With <a href="https://grok.com/share/c2hhcmQtMw_f2621998-1b7b-4d6f-81e0-993a6de5524e" class="nomod noPushState" target="grokFusionPowerPlantsDiscussion">assistance</a> by <a href="https://grok.com" class="nomod noPushState" target="grokHomepage">Grok.com</a> from <a href="https://x.ai" class="nomod noPushState" target="xaiHomepage">x.ai</a> (see also <a href="https://x.com/xai" class="nomod noPushState" target="xaiHomepageOnXdotCom">x.com/xai</a>).<br/>(C) + (R) 2026 by Rene AJM Veerman, building upon general progress in the science and engineering fields.</p>

    <h1 class="contentSectionTitle1">Games</h1>

    <div class="backdropped" style="width:27%;height:auto;margin-left:50px;"><h2><a href="https://github.com/aprescott/tenuki">Go (Chinese board game)</a></h2>
    <iframe src="https://aprescott.github.io/tenuki/examples/example_fuzzy_placement.html" style="width:100%;height:500px;"></iframe>
    </div>

    <h1 class="contentSectionTitle1" style="margin-left:50px">Tarot cardgame</h1 >
    <p class="backdropped" style="margin-left:50px">
    For live readings, go to <a href="https://oranum.com">oranum.com</a> (not officially affiliated/partnered with my own companies).
    </p>
    <?=naTarotDecksAlbum();?>

    <h1 class="contentSectionTitle1">Accreditions</h1>

    <p class="backdropped"><a href="https://afraid.org">Afraid.org FREE Domain Name Server services</a>.</p>

    <p class="backdropped"><a href="https://youtube.com">Youtube.com FREE public videoclips service</a>.</p>

    <h1 class="contentSectionTitle1">Accreditions : AIs</h1>

    <p class="backdropped"><a href="https://grok.com">Grok</a>.</p>

    <p class="backdropped"><a href="https://google.com">Gemini</a>.</p>

    <p class="backdropped"><a href="https://claude.ai/chat">Claude</a>.</p>

