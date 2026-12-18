<?php
/** Read-only integration fixture: execute in a loaded WP test site with Alpha 2 active (wp eval-file). */
if (!defined('ABSPATH')||!function_exists('abhnc_feed')) throw new RuntimeException('WordPress + ABH news module required.');
$root='https://news.example.org/feed';
$rss='<?xml version="1.0"?><rss version="2.0"><channel><title>Fixture</title><item><title>Testmeldung A</title><link>https://news.example.org/a?utm_source=x</link><description><![CDATA[<p>Ein öffentlicher Testhinweis.</p>]]></description><pubDate>Wed, 16 Dec 2026 10:00:00 GMT</pubDate></item><item><title>Andere Überschrift</title><link>https://news.example.org/a</link><description>Doppelt</description></item><item><title>Fremdlink</title><link>https://other.example.org/b</link></item><item><title>Testmeldung B</title><link>https://news.example.org/b</link></item></channel></rss>';
$atom='<feed xmlns="http://www.w3.org/2005/Atom"><entry><title>Atom-Nachricht</title><link rel="alternate" href="https://news.example.org/atom"/><summary>Testhinweis</summary></entry></feed>';
$html='<html><head><title>News</title></head><body><article><h2><a href="/news/a">Artikel A</a></h2><p>Beschreibung A</p></article><article><h2><a href="/news/b">Artikel B</a></h2><p>Beschreibung B</p></article></body></html>';
$feed=abhnc_feed($rss,$root);$at=abhnc_feed($atom,$root);$articles=abhnc_html($html,$root);
$checks=array(
 'rss_dedupe_same_host'=>count($feed)===2,
 'rss_plain_text'=>($feed[0]['snippet']??'')==='Ein öffentlicher Testhinweis.',
 'atom'=>count($at)===1&&($at[0]['title']??'')==='Atom-Nachricht',
 'html_discovery'=>count($articles)===2&&($articles[0]['url']??'')==='https://news.example.org/news/a',
 'html_robots'=>abhnc_html('<html><head><meta name="robots" content="nosnippet"><title>Verbot</title></head></html>',$root)===array(),
 'xml_entities'=>abhnc_feed('<!DOCTYPE rss [<!ENTITY x SYSTEM "file:///etc/passwd">]><rss>&x;</rss>',$root)===array(),
 'blocked_ip'=>abhnc_url('https://127.0.0.1/feed')==='',
 'blocked_private_host'=>abhnc_url('https://router.local/feed')==='',
 'blocked_protocol'=>abhnc_url('http://news.example.org/feed')==='',
 'blocked_credentials'=>abhnc_url('https://user:pass@news.example.org/feed')==='',
 'blocked_secret_query'=>abhnc_url('https://news.example.org/feed?token=abc')==='',
 'blocked_redirect_scope'=>abhnc_link($root,'https://other.example.org/a')==='',
 'canonical_tracking'=>abhnc_canonical('https://news.example.org/a?utm_source=x&b=2&a=1')===abhnc_canonical('https://news.example.org/a?a=1&b=2'),
 'robots_disallow'=>!abhnc_robots_allowed("User-agent: *\nDisallow: /news\n",'/news/a'),
 'robots_delay'=>!abhnc_robots_allowed("User-agent: ABHNC\nCrawl-delay: 10\n",'/news/a'),
 'robots_other'=>abhnc_robots_allowed("User-agent: OtherBot\nDisallow: /\n",'/news/a'),
 'classification'=>abhnc_classify(array('title'=>'Produktinnovation für Nutzfahrzeuge'))['kind']==='novelty',
 'max_candidates'=>count(abhnc_unique(array_map(function($i)use($root){return abhnc_candidate($root,'Test '.$i,'/test/'.$i,'');},range(1,20))))===8,
);
$grid='<html><head><title>News overview</title></head><body><nav><h2><a href="/contact">Kontakt zur Redaktion</a></h2></nav><div><h2><a href="/news/a">Kühlfahrzeuge für Lebensmitteltransporte</a></h2><p>Neuer Kühlaufbau</p></div><div><a href="/news/b"><h3>Mobile Werkstatt für Handwerk</h3></a></div><div><h2>Neue Pritsche für die Baustelle</h2><a href="/news/c">Weiterlesen</a></div><h2><a href="/news/d" rel="nofollow">Test mit nofollow</a></h2></body></html>';
$cards=abhnc_html($grid,'https://news.example.org/news');
$checks['html_heading_cards']=count($cards)===3&&$cards[0]['title']==='Kühlfahrzeuge für Lebensmitteltransporte'&&$cards[2]['url']==='https://news.example.org/news/c';
$checks['generic_overview_not_article']=abhnc_html('<html><head><title>Nachrichtenübersicht</title></head></html>',$root)===array();
$checks['explicit_single_article']=count(abhnc_html('<html><head><meta property="og:type" content="article"><title>Einzelmeldung</title></head></html>',$root))===1;
$rel=abhnc_relevance(array('title'=>'Elektrotransporter für Lebensmittel und Kühltechnik'));
$checks['relevance_topics']=$rel['level']==='hoch'&&in_array('Kühltransport',$rel['topics'],true)&&in_array('Elektromobilität',$rel['topics'],true);
$m=abhnc_catalog_mentions(array('title'=>'MAN TGE mit Kühlaufbau'),array('vehicles'=>array(array('id'=>1,'base_vehicle'=>'MAN TGE'),array('id'=>2,'base_vehicle'=>'MAN TGX'))));
$checks['explicit_model_mention']=$m['vehicles']===array(1);
$checks['inactive_source_no_fetch']=is_wp_error(abhnc_read_candidates(array('enabled'=>false,'rights'=>false)));
$checks['duplicate_existing_manual']=!empty(abhsp_news_posts())?abhnc_duplicate(abhnc_candidate($root,abhsp_news_posts()[0]->post_title,'/legacy','')):true;
$kress='<html><head><base href="https://www.kress.eu/"><title>Übersicht</title></head><body><div class="layout_acsi_news layout_latest"><span class="news_startseite_uebersicht_headline"><a href="de/news/news-detail/fixture.html">Kühlkoffer als Testmeldung</a></span><a href="de/news/news-detail/fixture.html">Ein synthetischer Quellenhinweis.</a></div><div class="layout_acsi_news layout_latest"><span class="news_startseite_uebersicht_headline"><a href="https://other.example.org/de/news/news-detail/fixture.html">Fremder Link</a></span></div></body></html>';
$cards=abhnc_html($kress,'https://www.kress.eu/de/news.html');
$checks['kress_card_base']=count($cards)===1&&$cards[0]['url']==='https://www.kress.eu/de/news/news-detail/fixture.html'&&$cards[0]['snippet']==='Ein synthetischer Quellenhinweis.';
$checks['kress_adapter_only_exact_source']=abhnc_html($kress,'https://news.example.org/news')===array();
$checks['foreign_base_not_used']=abhnc_html('<html><head><base href="https://other.example.org/"></head><article><h2><a href="/news/a">Erste Testmeldung</a></h2></article></html>',$root)[0]['url']==='https://news.example.org/news/a';
foreach($checks as $name=>$ok)if(!$ok)throw new RuntimeException('News test failed: '.$name);
echo wp_json_encode($checks);
