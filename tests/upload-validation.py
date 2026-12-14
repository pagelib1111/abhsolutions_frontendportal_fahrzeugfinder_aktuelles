"""Exercise actual PHP multipart request parsing + is_uploaded_file. WP MIME helper is mocked."""
import io, pathlib, socket, subprocess, time
from PIL import Image
import requests
root=pathlib.Path(__file__).parent
with socket.socket() as sock:
    sock.bind(('127.0.0.1',0));port=sock.getsockname()[1]
url=f'http://127.0.0.1:{port}/upload-validation-fixture.php'
server=subprocess.Popen(['php','-d','upload_max_filesize=20M','-d','post_max_size=80M','-d','max_file_uploads=20','-S',f'127.0.0.1:{port}','-t',str(root)],stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
count=0
def image(fmt,sz=(32,24)):
    b=io.BytesIO();Image.new('RGB',sz,(40,80,120)).save(b,format=fmt);return b.getvalue()
png=image('PNG');jpeg=image('JPEG');webp=image('WEBP')
def check(x,label):
    global count
    assert x,label;count+=1;print('PASS '+label,flush=True)
def call(files,extra=None,main=False):
    data={'abhsp_gallery_form':'1'};data.update(extra or {})
    return requests.post(url+('?main=1' if main else ''),data=data,files=files,timeout=10).json()
def gallery(*entries):return [('abhsp_gallery_upload[]',e) for e in entries]
try:
    for _ in range(50):
        try:requests.get(url,timeout=.1);break
        except requests.RequestException:time.sleep(.05)
    else:raise RuntimeError('PHP server not reachable')
    r=call(gallery(('a.png',png,'image/png'),('b.jpg',jpeg,'image/jpeg'),('c.webp',webp,'image/webp')),{'abhsp_gallery_upload_count':'3'});check(r=={'ok':True,'keep':[],'count':3},'Three real PNG/JPG/WebP multipart uploads accepted')
    r=call(gallery(('bad.jpg',b'not an image','image/jpeg')));check(not r['ok'],'Forged MIME rejected by actual image header check')
    r=call(gallery(('wrong.jpg',png,'image/jpeg')));check(not r['ok'],'Filename/image-type mismatch rejected')
    r=call(gallery(('bad.txt',png,'image/png')));check(not r['ok'],'Disallowed filename extension rejected')
    r=call(gallery(('big.png',png+b'\0'*(10*1024*1024),'image/png')));check(not r['ok'],'Per-file size limit rejected')
    r=call(gallery(('big-pixels.png',image('PNG',(6500,6500)),'image/png')));check(not r['ok'],'Over 40 megapixels rejected')
    r=call(gallery(*[(f'{i}.png',png,'image/png') for i in range(13)]));check(not r['ok'],'More than twelve new images rejected')
    large=png+b'\0'*(9*1024*1024);r=call(gallery(*[(f'{i}.png',large,'image/png') for i in range(5)]));check(not r['ok'],'Combined 40 MB gallery upload limit enforced')
    r=call(gallery(('a.png',png,'image/png')),{'abhsp_gallery_upload_count':'2'});check(not r['ok'],'Missing upload detected by expected count')
    r=call(gallery(('a.png',png,'image/png')),{'target':'21','abhsp_gallery_keep[]':'56','abhsp_gallery_upload_count':'1'});check(r=={'ok':True,'keep':[56],'count':1},'Retained existing image plus new multipart upload accepted')
    r=call(gallery(('a.png',png,'image/png')),{'target':'21','abhsp_gallery_keep[]':'999'});check(not r['ok'],'Unrelated attachment ID rejected with actual upload')
    r=call(gallery(*[(f'{i}.png',png,'image/png') for i in range(12)]),{'target':'21','abhsp_gallery_keep[]':'56'});check(not r['ok'],'Combined existing and new image limit enforced')
    r=call([('main',('main.jpg',jpeg,'image/jpeg'))],main=True);check(r=={'ok':True,'main':True},'Real single main image upload accepted')
    r=call([('main',('fake.jpg',b'not an image','image/jpeg'))],main=True);check(not r['ok'],'Forged main image rejected')
    print(f'TOTAL {count} PASS')
finally:
    server.terminate();server.wait(timeout=5)
