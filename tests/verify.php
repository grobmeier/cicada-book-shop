<?php
declare(strict_types=1);

// These checks change sample data. Run only inside the disposable test copy.
if (PHP_SAPI !== 'cli' || getcwd() !== '/tmp/demo' || !is_file('/tmp/demo/.isolated-test')) {
    exit("Use sh tests/run.sh to run the checks in a disposable directory.\n");
}


$checks=0;
function check($ok, $description) {
    global $checks;
    if (!$ok) throw new Exception($description);
    $checks++;
}
function server($port) {
    $proc = proc_open([PHP_BINARY,'-S',"127.0.0.1:$port",'-t','public','public/index.php'],
        [0=>['file','/dev/null','r'],1=>['file','/tmp/server.log','a'],2=>['file','/tmp/server.log','a']],$pipes);
    register_shutdown_function(function()use($proc) {proc_terminate($proc);proc_close($proc);});
    for ($i=0;$i<100;$i++) {
        if ($fp=@fsockopen('127.0.0.1',$port)) {fclose($fp);return;}
        usleep(10000);
    }
    throw new Exception('Server startup failed');
}
function hit($method,$path,$status=200,$contains='',$headers=[],$requestHeaders=[]) {
    $ctx=stream_context_create(['http'=>['ignore_errors'=>true,'method'=>$method,'timeout'=>5,
        'header'=>$requestHeaders,'follow_location'=>0]]);
    $body=file_get_contents("http://127.0.0.1:8080".$path,false,$ctx);
    $response=http_get_last_response_headers();
    $route=explode('/',$path)[1];
    check(str_contains($response[0]," $status "),"Expected $status for $method $route, got ".$response[0]);
    check(str_contains($body,$contains),"$method $route did not include expected body");
    foreach (['Cache-Control: no-store','Referrer-Policy: no-referrer',...$headers] as $entry) {
        check(in_array($entry,$response,true),"Missing $entry");
    }
    return $body;
}
function demo($slug) {
    $html=hit('POST','/demo/'.$slug,200,'Demo complete');
    check(preg_match('~action="(/download/[a-f0-9]{64})"~',$html,$m),'Demo form');
    return $m[1];
}
function cli($slug,$success) {
    $command=proc_open([PHP_BINARY,'shop.php','grant',$slug],[1=>['pipe','w'],2=>['file','/tmp/cli.log','a']],$pipes);
    $link=trim(stream_get_contents($pipes[1]));
    fclose($pipes[1]);
    check(proc_close($command)===($success?0:1),'CLI status');
    if (!$success) {check($link==='','No link for unknown item');return;}
    check(preg_match('~^https://store.example.org(/download/[a-f0-9]{64})$~D',$link,$m),'Seller origin');
    return $m[1];
}
function configure($config) {
    file_put_contents('catalogue.php',"<?php return ".var_export($config,true).";\n");
}
function stored($path) {
    return 'grants/'.hash('sha256',basename($path)).'.grant';
}
echo 'Runtime ',PHP_VERSION,PHP_EOL;
$shop=require 'catalogue.php';
server(8080);
server(8081);
$catalogue=hit('GET','/',200,'Demo shop');
foreach ($shop['books'] as $slug=>$book) {
    check(str_contains($catalogue,'href="/books/'.$slug.'"'),'Catalogue link');
    hit('GET','/books/'.$slug,200,'Try demo checkout');
    $path=demo($slug);
    $record=file_get_contents(stored($path));
    check(!str_contains($record,basename($path)),'No token on disk');
    check(abs(json_decode($record)[0]-time()-86400)<5,'24 hours');
    hit('HEAD',$path);
    hit('GET',$path,200,'Download TXT');
    $body=hit('POST',$path,200,'',['Content-Disposition: attachment; filename="'.$book['file'].'"','Content-Type: application/octet-stream']);
    check($body===file_get_contents('samples/'.$book['file']),'Bytes for '.$slug);
    hit('POST',$path,410);
    hit('GET',$path,410);
    echo "$slug listing, checkout, preview, byte comparison and reuse passed\n";
}
hit('GET','/books/unknown',404);
hit('POST','/demo/unknown',404);
hit('GET','/demo/sky',405);
hit('POST','/demo/sky',403,'',[],['Sec-Fetch-Site: cross-site']);
hit('GET','/download/invalid',410);
hit('POST','/download/'.str_repeat('f',64),410);
cli('sky',false);
$path=demo('sky');
$file=stored($path);
$record=json_decode(file_get_contents($file));
$record[0]=time()-1;
file_put_contents($file,json_encode($record));
hit('GET',$path,410);hit('POST',$path,410);
touch($file,time()-87000);
$demoPath=demo('sky');
check(!file_exists($file),'Expired grant cleanup');
foreach (['catalogue.php','shop.php','lib/Cicada.php','views/shop.php','samples/reading-the-sky.txt',stored($demoPath)] as $private) {
    hit('GET','/'.$private,404);
}
echo "Private paths, expiry, invalid links, wrong methods and unknown books passed\n";
mkdir('books');
$binary="sample\0binary".random_bytes(2048);
file_put_contents('books/reading-the-sky.txt',$binary);
$shop['books']=['sky'=>$shop['books']['sky']];
$shop['demo']=false;
$shop['origin']='https://store.example.org';
$shop['books']['sky']['title']='<b>Book & "Sky"</b>';
$shop['books']['sky']['checkout']='https://checkout.example.org/sky?ref=one&mode=test';
configure($shop);
hit('GET','/',200,'&lt;b&gt;Book &amp; &quot;Sky&quot;&lt;/b&gt;');
$html=hit('GET','/books/sky',200,'href="https://checkout.example.org/sky?ref=one&amp;mode=test"');
check(!str_contains($html,'/demo/'),'No demo action in seller mode');
hit('POST','/demo/sky',404);
hit('GET','/books/reading-the-sky.txt',404);
hit('POST',$demoPath,410);
hit('GET','/books/sky?paid=1',200,'Buy for');
check(count(glob('grants/*.grant'))===1,'Checkout redirect grants nothing');
cli('other',false);
$path=cli('sky',true);
hit('GET',$path,200,'Your download');
hit('GET',$path);
check(hit('POST',$path)===$binary,'Seller bytes');
hit('POST',$path,410);
echo "Seller mode, escape handling, placeholder checkout, mode isolation, CLI and delivery passed\n";
for ($i=0;$i<10;$i++) {
    $path=cli('sky',true);
    $streams=[];
    foreach ([8080,8081] as $port) {
        $fp=fsockopen('127.0.0.1',$port);
        stream_set_timeout($fp,4);
        fwrite($fp,"POST $path HTTP/1.1\r\nHost: localhost\r\nContent-Length: 0\r\nConnection: close\r\n");
        $streams[]=$fp;
    }
    foreach ($streams as $fp) fwrite($fp,"\r\n");
    $statuses=[];
    foreach ($streams as $fp) {
        [$head,$body]=explode("\r\n\r\n",stream_get_contents($fp),2);
        $statuses[]=$status=(int)explode(' ',$head)[1];
        check(($status===200 && $body===$binary) || ($status===410 && !str_contains($body,$binary)),'Race body');
        fclose($fp);
    }
    sort($statuses);
    check($statuses===[200,410],'Exactly one successful download');
}
echo "10 concurrent pairs passed with one 200 and one 410 each\n";
foreach (['http://checkout.example.org','javascript:void(0)','https://name@example.org',null] as $bad) {
    $test=$shop;
    $test['books']['sky']['checkout']=$bad;
    configure($test);
    hit('GET','/',503);
    cli('sky',false);
}
$shop['books']['sky']['file']='../samples/reading-the-sky.txt';
configure($shop);
hit('GET','/',503);
echo "Invalid checkout settings and file rejected\n";
echo "$checks checks passed\n";
