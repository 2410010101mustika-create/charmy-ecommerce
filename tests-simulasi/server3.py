# SERVER TIRUAN (BUKAN PHP/MySQL asli): meniru kontrak JSON backend tim + tambahan untuk menguji JS frontend.
import json, os, sys, time, random, re, secrets
from http.server import SimpleHTTPRequestHandler, ThreadingHTTPServer
from urllib.parse import urlparse, parse_qs
from email.parser import BytesParser
from email.policy import default
ROOT=sys.argv[1]; PORT=int(sys.argv[2]); SHIP=10000
def money(x): return '%.2f'%x
def now(): return time.strftime('%Y-%m-%d %H:%M:%S')
cats={1:('Keychain','keychain'),2:('Bag Charm','bag-charm'),3:('Phone Charm','phone-charm')}
P={1:dict(id=1,category_id=1,name='Ganci Boneka Kucing',price=14900,stock=18,low=10,image='images/products/ganci-boneka-kucing.jpg',status='aktif',description='Gantungan kunci boneka kucing.'),
 2:dict(id=2,category_id=1,name='Boneka Kucing & Anjing',price=35000,stock=12,low=10,image='images/products/boneka-kucing-anjing.jpg',status='aktif',description='Boneka mini.'),
 3:dict(id=3,category_id=2,name='Hiasan HP Manik-Manik Aesthetic',price=15000,stock=25,low=10,image='images/products/hiasan-hp-manik-manik.jpg',status='aktif',description='Manik.'),
 4:dict(id=4,category_id=2,name='Gantungan Manik-Manik Aesthetic',price=18000,stock=3,low=10,image='images/products/gantungan-manik-manik.jpg',status='aktif',description='Pastel.'),
 5:dict(id=5,category_id=3,name='Phone Charm Colorful',price=12000,stock=30,low=10,image='images/products/phone-charm-colorful.jpg',status='aktif',description='Warna-warni.')}
reviews={1:[5,4],3:[5]}
users={1:dict(id=1,name='Admin Charmy',email='admin@charmy.com',phone='081200000000',role='admin',pw='Admin123',active=1),
       2:dict(id=2,name='Ariana Putri',email='ariana@gmail.com',phone='081234567891',role='customer',pw='Test1234',active=1)}
addr={2:[dict(id=1,label='Rumah',recipient_name='Ariana Putri',phone='081234567891',address_line='Jl. Ahmad Yani No. 25',city='Banjarmasin',province='Kalimantan Selatan',postal_code='70236',is_default=1)]}
carts={}; wish={}; notifs=[]; orders=[]; pay={}; ship={}; resets={}; sess={}
vouchers=[dict(id=1,code='HEMAT10',description='Diskon 10%',type='percent',value=10,min_purchase=20000,max_discount=5000,quota=5,used_count=0,starts_at=None,ends_at=None,is_active=1)]
banners=[dict(id=1,title='Diskon Akhir Tahun',subtitle='Gunakan kode HEMAT10',image=None,link_url='katalog.html',sort_order=0,starts_at=None,ends_at=None,is_active=1)]
def pubu(u): return dict(id=u['id'],name=u['name'],email=u['email'],phone=u['phone'],role=u['role'])
class H(SimpleHTTPRequestHandler):
    def __init__(s,*a,**k): super().__init__(*a,directory=ROOT,**k)
    def log_message(s,*a): pass
    def send(s,obj,code=200,cookie=None,ctype='application/json',raw=False):
        b=obj.encode() if raw else json.dumps(obj).encode()
        s.send_response(code); s.send_header('Content-Type',ctype); s.send_header('Content-Length',str(len(b)))
        if cookie: s.send_header('Set-Cookie',cookie)
        s.end_headers(); s.wfile.write(b)
    def ok(s,msg,data=None,**x):
        o={'success':True,'message':msg}
        if data is not None: o['data']=data
        o.update(x); s.send(o)
    def err(s,msg,status=400,**x): s.send({'success':False,'message':msg,**x},status)
    def sid(s):
        for p in (s.headers.get('Cookie') or '').split(';'):
            if p.strip().startswith('CHARMYSESS='): return p.strip()[11:]
    def me(s): d=sess.get(s.sid()); return users.get(d) if d else None
    def need(s,admin=False):
        u=s.me()
        if not u: s.err('Silakan login terlebih dahulu',401); return None
        if admin and u['role']!='admin': s.err('Akses ditolak',403); return None
        return u
    def body(s):
        n=int(s.headers.get('Content-Length',0)); raw=s.rfile.read(n) if n else b''; ct=s.headers.get('Content-Type','')
        if ct.startswith('multipart/'):
            m=BytesParser(policy=default).parsebytes(b'Content-Type: '+ct.encode()+b'\r\n\r\n'+raw); d={}
            for part in m.iter_parts(): d[part.get_param('name',header='content-disposition')]='__file__' if part.get_filename() else part.get_content()
            return d
        if not ct.startswith('application/json'): return {'__bad_ct':True}
        try: return json.loads(raw or b'{}')
        except: return {}
    def login_cookie(s,uid,body):
        sid=secrets.token_hex(8); sess[sid]=uid
        s.send(body,200,cookie='CHARMYSESS='+sid+'; Path=/; HttpOnly')
    def cart_view(s,uid,code=None):
        c=carts.get(uid,{}); items=[dict(id=i+1,product_id=pid,name=P[pid]['name'],price=money(P[pid]['price']),quantity=q,subtotal=money(P[pid]['price']*q),image=P[pid]['image'],stock=P[pid]['stock']) for i,(pid,q) in enumerate(c.items())]
        sub=sum(P[p]['price']*q for p,q in c.items()); sh=SHIP if items else 0
        return items,sub,sh
    def vdisc(s,code,sub):
        v=next((x for x in vouchers if x['code']==code.upper() and x['is_active']),None)
        if not v: raise ValueError('Kode voucher tidak valid')
        if v['quota'] is not None and v['used_count']>=v['quota']: raise ValueError('Kuota voucher sudah habis')
        if sub<v['min_purchase']: raise ValueError('Minimal belanja Rp %d untuk voucher ini'%v['min_purchase'])
        d=sub*v['value']/100 if v['type']=='percent' else v['value']
        if v['max_discount']: d=min(d,v['max_discount'])
        return v,int(min(d,sub))
    def orow(s,o): return dict(id=o['id'],order_code=o['code'],subtotal=money(o['subtotal']),shipping_cost=money(o['ship']),discount=money(o['disc']),total_amount=money(o['subtotal']+o['ship']-o['disc']),payment_method=o['method'],payment_status=o['pstatus'],order_status=o['status'],ordered_at=o['at'])
    def detail(s,o):
        r=s.orow(o); r.update(user_id=o['uid'],shipping_name=o['sname'],shipping_phone=o['sphone'],shipping_address=o['saddr'],notes=o['notes'],updated_at=o['at'],voucher_code=o.get('vcode'))
        sh=ship[o['id']]; p=pay[o['id']]
        return dict(order=r,items=[dict(product_id=i[0],product_name=i[1],unit_price=money(i[2]),quantity=i[3],subtotal=money(i[2]*i[3])) for i in o['items']],
            shipping=dict(courier=sh.get('courier'),tracking_number=sh.get('resi'),status=sh.get('status','belum_dikirim'),shipped_at=sh.get('shipped_at'),delivered_at=sh.get('delivered_at'),estimated_arrival=None,cost=money(o['ship'])),
            payment=dict(method=o['method'],amount=r['total_amount'],status=p['status'],payment_type=p.get('type'),gateway_status=p.get('gw'),paid_at=p.get('paid_at')))
    def notify(s,uid,oid,typ,title,msg): notifs.append(dict(id=len(notifs)+1,uid=uid,order_id=oid,type=typ,title=title,message=msg,is_read=0,created_at=now()))
    def cancel(s,o,pst):
        if o['status']=='dibatalkan': return
        o['status']='dibatalkan'
        if pst: o['pstatus']=pst; pay[o['id']]['status']=pst
        for pid,_,_,q in o['items']: P[pid]['stock']+=q
        if o.get('vcode'):
            for v in vouchers:
                if v['code']==o['vcode']: v['used_count']=max(0,v['used_count']-1)
    def api(s,method,path,q):
        ep=path[len('/backend/api/'):]; b=s.body() if method=='POST' else {}
        if method=='POST' and b.get('__bad_ct') and ep!='admin/upload_image.php': return s.err('Content-Type harus application/json',415)
        if ep=='health.php': return s.send({'status':'ok','database':'skip'})
        if ep=='auth/check.php':
            u=s.need(); 
            if u: s.ok('OK',pubu(u))
            return
        if ep=='auth/register.php':
            e={}
            if len(b.get('name',''))<2: e['name']='Nama minimal 2 karakter'
            if not re.match(r'^[^@\s]+@[^@\s]+\.[^@\s]+$',b.get('email','')): e['email']='Format email tidak valid'
            if not re.match(r'^(\+62|62|0)[0-9]{8,14}$',b.get('phone','')): e['phone']='Nomor WhatsApp tidak valid'
            pw=b.get('password','')
            if len(pw)<8 or not re.search('[A-Za-z]',pw) or not re.search('[0-9]',pw): e['password']='Kata sandi minimal 8 karakter dan mengandung huruf serta angka'
            if pw!=b.get('password_confirm'): e['password_confirm']='Konfirmasi kata sandi tidak sama'
            if e: return s.err('Data pendaftaran tidak valid',422,errors=e)
            if any(u['email']==b['email'].lower() for u in users.values()): return s.err('Email sudah terdaftar',409,errors={'email':'Email sudah terdaftar'})
            uid=max(users)+1; users[uid]=dict(id=uid,name=b['name'],email=b['email'].lower(),phone=b['phone'],role='customer',pw=pw,active=1)
            return s.login_cookie(uid,{'success':True,'message':'Pendaftaran berhasil','data':pubu(users[uid])})
        if ep=='auth/login.php':
            u=next((x for x in users.values() if x['email']==b.get('email','').lower() and x['pw']==b.get('password')),None)
            if not u: return s.err('Email atau kata sandi salah',401)
            return s.login_cookie(u['id'],{'success':True,'message':'Login berhasil','data':pubu(u)})
        if ep=='auth/logout.php': sess.pop(s.sid(),None); return s.ok('Logout berhasil')
        if ep=='auth/forgot_password.php':
            u=next((x for x in users.values() if x['email']==b.get('email','').lower()),None); x={}
            if u: t=secrets.token_hex(32); resets[t]=u['id']; x['dev_reset_link']='http://127.0.0.1:%d/frontend/reset-sandi.html?token=%s'%(PORT,t)
            return s.ok('Jika email terdaftar, tautan reset telah dikirim.',None,**x)
        if ep=='auth/reset_password.php':
            uid=resets.pop(b.get('token',''),None)
            if not uid: return s.err('Token tidak valid atau sudah kedaluwarsa',400)
            users[uid]['pw']=b['password']; return s.ok('Kata sandi berhasil diubah')
        if ep=='products/index.php':
            d=[]
            for p in sorted(P.values(),key=lambda x:x['id']):
                if p['status']!='aktif': continue
                rv=reviews.get(p['id'],[])
                d.append(dict(id=p['id'],category_id=p['category_id'],category_name=cats[p['category_id']][0],name=p['name'],slug=p['name'].lower().replace(' ','-'),description=p['description'],price=money(p['price']),stock=p['stock'],image=p['image'],status='aktif',low_stock_threshold=p['low'],created_at='2026-10-%02d 10:00:00'%p['id'],rating=('%.1f'%(sum(rv)/len(rv)) if rv else None),review_count=len(rv)))
            return s.send({'success':True,'message':'ok','total':len(d),'data':d})
        if ep=='banners/index.php': return s.ok('OK',[dict(id=x['id'],title=x['title'],subtitle=x['subtitle'],image=x['image'],link_url=x['link_url']) for x in banners if x['is_active']])
        if ep=='payments/notify.php': return s.ok('OK')
        u=s.need(admin=ep.startswith('admin/'))
        if not u: return
        uid=u['id']
        if ep=='user/profile.php':
            if method=='POST': u.update(name=b['name'],email=b['email'],phone=b['phone']); return s.ok('Profil diperbarui',pubu(u))
            return s.ok('OK',pubu(u))
        if ep=='addresses/index.php': return s.ok('OK',addr.get(uid,[]))
        if ep in('addresses/create.php','addresses/update.php'):
            e={}
            if len(b.get('address_line',''))<5: e['address_line']='Alamat lengkap wajib diisi'
            if not b.get('city'): e['city']='Kota wajib diisi'
            if e: return s.err('Data alamat tidak valid',422,errors=e)
            L=addr.setdefault(uid,[]); first=not L
            d=dict(label=b.get('label') or 'Rumah',recipient_name=b['recipient_name'],phone=b['phone'],address_line=b['address_line'],city=b['city'],province=b['province'],postal_code=b.get('postal_code') or None,is_default=1 if (b.get('is_default') or first) else 0)
            if d['is_default']:
                for a in L: a['is_default']=0
            if ep.endswith('update.php'):
                a=next((x for x in L if x['id']==b['id']),None)
                if not a: return s.err('Alamat tidak ditemukan',404)
                a.update(d); return s.ok('Alamat diubah')
            d['id']=100*uid+len(L)+1; L.append(d); return s.ok('Alamat ditambahkan',{'id':d['id']})
        if ep=='addresses/delete.php':
            L=addr.get(uid,[]); n=len(L); addr[uid]=[a for a in L if a['id']!=b.get('id')]; return s.ok('Alamat dihapus') if len(addr[uid])<n else s.err('Alamat tidak ditemukan',404)
        if ep=='addresses/set_default.php': return s.ok('OK')
        if ep=='wishlist/index.php': return s.ok('OK',[dict(product_id=p,created_at=now()) for p in wish.get(uid,[])])
        if ep=='wishlist/add.php': wish.setdefault(uid,[]); (b['product_id'] in wish[uid]) or wish[uid].append(b['product_id']); return s.ok('OK')
        if ep=='wishlist/remove.php': wish.setdefault(uid,[]); (b['product_id'] in wish[uid]) and wish[uid].remove(b['product_id']); return s.ok('OK')
        if ep=='notifications/index.php':
            r=[dict(id=n['id'],order_id=n['order_id'],type=n['type'],title=n['title'],message=n['message'],is_read=n['is_read'],created_at=n['created_at']) for n in reversed(notifs) if n['uid']==uid]
            return s.send({'success':True,'message':'OK','data':r,'unread_count':sum(1 for n in r if not n['is_read'])})
        if ep=='notifications/mark_read.php':
            for n in notifs:
                if n['uid']==uid and (b.get('all') or n['id']==b.get('id')): n['is_read']=1
            return s.ok('OK')
        if ep=='cart/index.php':
            items,sub,sh=s.cart_view(uid); return s.send({'success':True,'message':'ok','data':items,'subtotal':sub,'shipping_cost':sh,'discount':0,'total':sub+sh})
        if ep=='cart/add.php':
            pid,qn=b.get('product_id',0),b.get('quantity',1)
            if pid not in P or P[pid]['status']!='aktif': return s.err('Produk tidak ditemukan',404)
            c=carts.setdefault(uid,{}); n=c.get(pid,0)+qn
            if n>P[pid]['stock']: return s.err('Jumlah melebihi stok produk',422)
            c[pid]=n; return s.ok('Produk berhasil ditambahkan ke keranjang')
        if ep=='cart/update.php':
            pid,qn=b.get('product_id'),b.get('quantity',0); c=carts.get(uid,{})
            if pid not in c: return s.err('Produk tidak ada di keranjang',404)
            if qn>P[pid]['stock']: return s.err('Jumlah melebihi stok produk',422)
            c[pid]=qn; return s.ok('OK')
        if ep=='cart/delete.php':
            c=carts.get(uid,{})
            if b.get('product_id') in c: del c[b['product_id']]; return s.ok('OK')
            return s.err('Produk tidak ditemukan di keranjang',404)
        if ep=='vouchers/validate.php':
            items,sub,sh=s.cart_view(uid)
            if not items: return s.err('Keranjang masih kosong',422)
            try: v,d=s.vdisc(b.get('code',''),sub)
            except ValueError as e: return s.err(str(e),422,code='invalid_voucher')
            return s.ok('Voucher dapat dipakai',dict(code=v['code'],description=v['description'],discount=d,subtotal=sub,shipping_cost=sh,total=sub+sh-d))
        if ep=='orders/checkout.php':
            a=next((x for x in addr.get(uid,[]) if x['id']==b.get('address_id')),None)
            if not a: return s.err('Silakan pilih alamat pengiriman yang valid',422)
            items,sub,sh=s.cart_view(uid)
            if not items: return s.err('Keranjang masih kosong',422)
            for it in items:
                if it['quantity']>P[it['product_id']]['stock']: return s.err('Stok "%s" tidak mencukupi'%it['name'],422)
            disc=0; vcode=None
            if b.get('voucher_code'):
                try: v,disc=s.vdisc(b['voucher_code'],sub)
                except ValueError as e: return s.err(str(e),422,code='invalid_voucher')
                v['used_count']+=1; vcode=v['code']
            oid=len(orders)+1; code='CHM-%s-%03d'%(time.strftime('%y%m%d'),random.randint(0,999))
            o=dict(id=oid,code=code,uid=uid,sname=a['recipient_name'],sphone=a['phone'],saddr=a['address_line']+', '+a['city'],subtotal=sub,ship=sh,disc=disc,method=b['payment_method'],pstatus='menunggu_pembayaran',status='menunggu_pembayaran',at=now(),notes=b.get('notes'),vcode=vcode,items=[(i['product_id'],i['name'],P[i['product_id']]['price'],i['quantity']) for i in items])
            for it in items: P[it['product_id']]['stock']-=it['quantity']
            orders.append(o); pay[oid]=dict(status='menunggu_pembayaran'); ship[oid]={}; carts[uid]={}
            s.notify(uid,oid,'pesanan','Pesanan dibuat','Pesanan %s berhasil dibuat.'%code)
            return s.ok('Checkout berhasil',dict(order_id=oid,order_code=code,subtotal=sub,shipping_cost=sh,discount=disc,total_amount=sub+sh-disc,payment_method=b['payment_method'],payment_status='menunggu_pembayaran',voucher_code=vcode))
        if ep=='orders/history.php': return s.ok('OK',[s.orow(o) for o in reversed(orders) if o['uid']==uid])
        if ep=='orders/detail.php':
            o=next((o for o in orders if str(o['id'])==q.get('order_id') and o['uid']==uid),None)
            return s.ok('OK',s.detail(o)) if o else s.err('Pesanan tidak ditemukan',404)
        if ep=='orders/cancel.php':
            o=next((o for o in orders if o['id']==b.get('order_id') and o['uid']==uid),None)
            if not o: return s.err('Pesanan tidak ditemukan',404)
            if o['status']!='menunggu_pembayaran' or o['pstatus']=='lunas': return s.err('Pesanan dengan status ini tidak dapat dibatalkan',409)
            s.cancel(o,'kedaluwarsa'); return s.ok('Pesanan berhasil dibatalkan')
        if ep=='payments/create.php':
            o=next((o for o in orders if o['id']==b.get('order_id') and o['uid']==uid),None)
            if not o: return s.err('Pesanan tidak ditemukan',404)
            if o['status']!='menunggu_pembayaran': return s.err('Pesanan ini tidak sedang menunggu pembayaran',409)
            pay[o['id']]['token']='TEST-TOKEN-%d'%o['id']
            return s.ok('Snap token tersedia',dict(token=pay[o['id']]['token'],client_key='SB-Mid-client-TEST',snap_js='https://app.sandbox.midtrans.com/snap/snap.js'))
        if ep=='payments/sync.php':
            o=next((o for o in orders if o['id']==b.get('order_id') and o['uid']==uid),None)
            if not o: return s.err('Pesanan tidak ditemukan',404)
            if pay[o['id']].get('sim') and o['pstatus']!='lunas':
                o['pstatus']='lunas'; pay[o['id']].update(status='lunas',type='bank_transfer',gw='settlement',paid_at=now()); o['status']='diproses'
                s.notify(uid,o['id'],'pembayaran','Pembayaran berhasil','Pembayaran %s diterima.'%o['code'])
            return s.ok('OK',{'result':'paid' if o['pstatus']=='lunas' else 'pending'})
        if ep=='test/simulate_paid': pay[int(q['order_id'])]['sim']=True; return s.ok('ok')
        # ---------- admin ----------
        if ep=='admin/upload_image.php':
            if s.headers.get('X-Requested-With')!='fetch': return s.err('Permintaan tidak valid',403)
            return s.send({'success':True,'message':'Gambar berhasil diunggah','data':{'image':'images/uploads/p_test.png'}},201)
        if ep=='admin/index.php': return s.admin(method,q,b)
        s.err('not found: '+ep,404)
    def admin(s,method,q,b):
        a=q.get('action','')
        paid=[o for o in orders if o['pstatus']=='lunas' and o['status']!='dibatalkan']; tot=lambda o:o['subtotal']+o['ship']-o['disc']
        if a=='dashboard':
            today=time.strftime('%Y-%m-%d'); rev=sum(tot(o) for o in paid)
            best={}
            for o in paid:
                for pid,n,pr,qq in o['items']: best.setdefault(n,[0,0]); best[n][0]+=qq; best[n][1]+=pr*qq
            return s.ok('OK',dict(customers=sum(1 for x in users.values() if x['role']=='customer'),products=sum(1 for p in P.values() if p['status']=='aktif'),orders=len(orders),verify=0,lowStock=sum(1 for p in P.values() if p['status']=='aktif' and p['stock']<=p['low']),revenue=rev,daily=[dict(day=today,revenue=rev)] if rev else [],best=[dict(name=k,sold=v[0],revenue=v[1]) for k,v in best.items()],latest=[dict(id=o['id'],order_code=o['code'],ordered_at=o['at'],total_amount=money(tot(o)),order_status=o['status'],payment_status=o['pstatus'],customer=users[o['uid']]['name']) for o in reversed(orders[-8:])]))
        if a=='products': return s.ok('OK',[dict(P[k],price=money(P[k]['price']),low_stock_threshold=P[k]['low'],category_name=cats[P[k]['category_id']][0]) for k in sorted(P,reverse=True)])
        if a=='product': return s.ok('OK',dict(P[int(q['id'])],price=money(P[int(q['id'])]['price']),low_stock_threshold=P[int(q['id'])]['low']))
        if a=='product_save':
            if len(b.get('name',''))<2 or not str(b.get('price','')).lstrip('-').isdigit() or int(b['price'])<0: return s.err('Periksa nama, kategori, harga, stok, dan status produk',422)
            d=dict(category_id=b['category_id'],name=b['name'],price=int(b['price']),stock=int(b['stock']),low=int(b.get('low_stock_threshold',10)),status=b['status'],description=b.get('description'),image=b.get('image') or None)
            if b.get('id'): P[b['id']].update(d); return s.ok('Produk berhasil disimpan',{'id':b['id']})
            nid=max(P)+1; P[nid]=dict(id=nid,**d); return s.ok('Produk berhasil disimpan',{'id':nid})
        if a=='product_delete': P[b['id']]['status']='nonaktif'; return s.ok('Produk dinonaktifkan')
        if a=='stock_update': P[b['id']]['stock']=int(b['stock']); P[b['id']]['low']=int(b['low_stock_threshold']); return s.ok('Stok berhasil diperbarui')
        if a=='categories': return s.ok('OK',[dict(id=k,name=v[0],slug=v[1],description=None,product_count=sum(1 for p in P.values() if p['category_id']==k)) for k,v in cats.items()])
        if a=='category_save':
            if b.get('id'): cats[b['id']]=(b['name'],b['name'].lower()); return s.ok('Kategori disimpan',{'id':b['id']})
            nid=max(cats)+1; cats[nid]=(b['name'],b['name'].lower().replace(' ','-')); return s.ok('Kategori disimpan',{'id':nid})
        if a=='category_delete':
            if any(p['category_id']==b['id'] for p in P.values()): return s.err('Kategori masih dipakai produk, tidak bisa dihapus',409)
            cats.pop(b['id'],None); return s.ok('Kategori dihapus')
        if a=='orders': return s.ok('OK',[dict(id=o['id'],order_code=o['code'],ordered_at=o['at'],total_amount=money(tot(o)),payment_method=o['method'],payment_status=o['pstatus'],order_status=o['status'],customer=users[o['uid']]['name'],email=users[o['uid']]['email'],phone='',payment_type=pay[o['id']].get('type')) for o in reversed(orders)])
        if a=='order':
            o=next(o for o in orders if str(o['id'])==q['id']); d=s.detail(o); r=dict(d['order']); r.update(customer=users[o['uid']]['name'],email=users[o['uid']]['email'],customer_phone='',courier=ship[o['id']].get('courier'),tracking_number=ship[o['id']].get('resi'),gateway_status=pay[o['id']].get('gw'),payment_type=pay[o['id']].get('type'),items=d['items']); return s.ok('OK',r)
        if a=='order_update':
            o=next((o for o in orders if o['id']==b.get('id')),None)
            if not o: return s.err('Pesanan tidak ditemukan',404)
            if o['status'] in('selesai','dibatalkan'): return s.err('Pesanan sudah berstatus akhir dan tidak dapat diubah',409)
            if b.get('payment_status')=='lunas' and o['pstatus']!='lunas':
                o['pstatus']='lunas'; pay[o['id']]['status']='lunas'
                if not b.get('order_status') and o['status'] in('menunggu_pembayaran','menunggu_verifikasi'): o['status']='diproses'
                s.notify(o['uid'],o['id'],'pembayaran','Pembayaran terverifikasi','ok')
            ns=b.get('order_status')
            if ns and ns!=o['status']:
                flow={'menunggu_pembayaran':['diproses','dibatalkan'],'diproses':['dikirim','dibatalkan'],'dikirim':['selesai']}
                if ns not in flow.get(o['status'],[]): return s.err("Status tidak dapat diubah dari '%s' ke '%s'"%(o['status'],ns),422)
                if ns=='dikirim':
                    if not b.get('courier') or not b.get('tracking_number'): return s.err('Kurir dan nomor resi wajib diisi untuk status Dikirim',422)
                    ship[o['id']].update(courier=b['courier'],resi=b['tracking_number'],status='dikirim',shipped_at=now()); o['status']='dikirim'
                elif ns=='selesai': o['status']='selesai'; ship[o['id']].update(status='diterima',delivered_at=now())
                elif ns=='dibatalkan': s.cancel(o,None if o['pstatus']=='lunas' else 'ditolak')
                else: o['status']=ns
            return s.ok('Pesanan berhasil diperbarui')
        if a=='customers': return s.ok('OK',[dict(id=x['id'],name=x['name'],email=x['email'],phone=x['phone'],is_active=x['active'],created_at='',orders_count=sum(1 for o in orders if o['uid']==x['id']),total_spent=sum(tot(o) for o in paid if o['uid']==x['id'])) for x in users.values() if x['role']=='customer'])
        if a=='customer':
            x=users[int(q['id'])]; return s.ok('OK',dict(user=dict(id=x['id'],name=x['name'],email=x['email'],phone=x['phone'],is_active=x['active'],created_at=''),addresses=addr.get(x['id'],[]),orders=[dict(id=o['id'],order_code=o['code'],ordered_at=o['at'],total_amount=money(tot(o)),order_status=o['status'],payment_status=o['pstatus']) for o in orders if o['uid']==x['id']]))
        if a=='customer_toggle': users[b['id']]['active']=0 if users[b['id']]['active'] else 1; return s.ok('OK')
        if a=='report':
            rev=sum(tot(o) for o in paid); today=time.strftime('%Y-%m-%d')
            return s.ok('OK',dict(**{'from':q.get('from',today),'to':q.get('to',today)},summary=dict(revenue=rev,orders_count=len(paid),products_sold=sum(i[3] for o in paid for i in o['items']),average_order=(rev/len(paid) if paid else 0),all_orders=len(orders)),daily=[dict(day=today,revenue=rev)] if rev else [],best_sellers=[],by_status=[dict(order_status=k,n=sum(1 for o in orders if o['status']==k)) for k in set(o['status'] for o in orders)]))
        if a=='vouchers': return s.ok('OK',[dict(v,value=money(v['value']),min_purchase=money(v['min_purchase']),max_discount=money(v['max_discount']) if v['max_discount'] else None) for v in vouchers])
        if a=='voucher_save':
            if not re.match(r'^[A-Z0-9_-]{3,40}$',b.get('code','').upper()): return s.err('Kode voucher tidak valid',422)
            d=dict(code=b['code'].upper(),description=b.get('description'),type=b['type'],value=float(b['value']),min_purchase=float(b.get('min_purchase') or 0),max_discount=float(b['max_discount']) if b.get('max_discount') else None,quota=int(b['quota']) if b.get('quota') not in (None,'') else None,starts_at=None,ends_at=None,is_active=1 if b.get('is_active') else 0)
            if b.get('id'): next(v for v in vouchers if v['id']==b['id']).update(d)
            else: vouchers.append(dict(id=len(vouchers)+1,used_count=0,**d))
            return s.ok('Voucher disimpan')
        if a=='voucher_delete': next(v for v in vouchers if v['id']==b['id'])['is_active']=0; return s.ok('Voucher dinonaktifkan')
        if a=='banners': return s.ok('OK',banners)
        if a=='banner_save':
            d=dict(title=b['title'],subtitle=b.get('subtitle'),image=b.get('image') or None,link_url=b.get('link_url') or None,sort_order=int(b.get('sort_order') or 0),starts_at=None,ends_at=None,is_active=1 if b.get('is_active') else 0)
            if b.get('id'): next(x for x in banners if x['id']==b['id']).update(d)
            else: banners.append(dict(id=len(banners)+1,**d))
            return s.ok('Banner disimpan')
        if a=='banner_delete': banners[:]=[x for x in banners if x['id']!=b['id']]; return s.ok('Banner dihapus')
        s.err('Aksi admin tidak dikenal',404)
    def do_GET(s):
        u=urlparse(s.path); q={k:v[0] for k,v in parse_qs(u.query).items()}
        if u.path.startswith('/backend/api/'): return s.api('GET',u.path,q)
        if u.path.startswith('/frontend/admin/') and u.path.endswith('.php'): return s.admin_page(u.path,q)
        super().do_GET()
    def do_POST(s):
        u=urlparse(s.path); q={k:v[0] for k,v in parse_qs(u.query).items()}
        # admin ?action= via POST: path sama, parameter di query
        s.api('POST',u.path,q)
    def admin_page(s,path,q):
        name=os.path.basename(path); usr=s.me(); isad=usr and usr['role']=='admin'
        if name!='login.php' and not isad:
            s.send_response(302); s.send_header('Location','login.php'); s.end_headers(); return
        src=open(os.path.join(ROOT,path.lstrip('/'))).read()
        menu=[('dashboard','dashboard.php','Dashboard'),('produk','produk.php','Produk & Stok'),('pesanan','pesanan.php','Pesanan'),('pelanggan','pelanggan.php','Pelanggan'),('laporan','laporan.php','Laporan'),('promo','promo.php','Promo & Voucher')]
        def head(m):
            active,page=m.group(2),m.group(3); nav=''.join('<a href="%s"%s>%s</a>'%(h,' class="active"' if k==active else '',l) for k,h,l in menu)
            return '<!DOCTYPE html><html><head><meta charset="UTF-8"><link rel="stylesheet" href="../css/style.css"><link rel="stylesheet" href="../css/pages.css"><link rel="stylesheet" href="admin.css"></head><body class="adm" data-page="%s"><div class="adm__shell"><aside class="adm__side"><nav>%s</nav><div class="adm__me"><b>%s</b><button id="admLogout">x</button></div></aside><main class="adm__main">'%(page,nav,usr['name'] if usr else '')
        src=re.sub(r"<\?php require __DIR__ \. '/_guard\.php'; require __DIR__ \. '/_layout\.php';\s*(?:\$editId = [^;]*;\s*)?admin_head\((?:'([^']*)'|[^,]*), '(\w+)', '([\w-]+)'\); \?>",head,src)
        src=src.replace('<?php admin_foot(); ?>','</main></div><script src="admin.js"></script></body></html>')
        src=src.replace("<?= $editId ? 'Edit Produk' : 'Tambah Produk' ?>",'Produk'); src=re.sub(r"<\?= \$editId \?>",q.get('id','0'),src); src=re.sub(r"<\?= \(int\) \(\$_GET\['id'\] \?\? 0\) \?>",q.get('id','0'),src)
        src=re.sub(r"^<\?php.*?\?>\s*",'',src,flags=re.S)
        s.send(src,200,ctype='text/html; charset=utf-8',raw=True)
ThreadingHTTPServer(('127.0.0.1',PORT),H).serve_forever()
