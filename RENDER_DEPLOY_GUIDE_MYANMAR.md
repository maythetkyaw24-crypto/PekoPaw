# Peko Paw – Render + TiDB Cloud Deployment Guide

ဒီ project ကို Render ရဲ့ Docker Web Service အဖြစ် deploy လုပ်ဖို့ ပြင်ဆင်ထားပါတယ်။ Laravel source code၊ routes၊ database schema နဲ့ UI ကို မပြောင်းထားပါ။ Deployment အတွက် Dockerfile, Apache config, entrypoint နဲ့ render.yaml ကို ထည့်ထားပါတယ်။

## Project အချက်အလက်
- Laravel 12
- `composer.lock` ရဲ့ Composer platform check အရ PHP >= 8.4.1 လိုအပ်ပါတယ်။ Docker image က PHP 8.4 Apache ကို အသုံးပြုပါတယ်။
- Frontend က public CSS/JS ဖြစ်တဲ့အတွက် Node/Vite build မလိုပါ။
- TiDB Cloud ကို MySQL protocol နဲ့ ချိတ်ဆက်ပါတယ်။
- Demo အတွက် `PAYMENT_DRIVER=sandbox` သတ်မှတ်ထားပါတယ်။ ဒါက real money မရွှေ့ပါ။ Stripe test mode သုံးချင်ရင် Render Environment မှ `PAYMENT_DRIVER=stripe`, `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET` ကို ကိုယ်တိုင်သတ်မှတ်ပါ။

## 1. GitHub သို့ တင်ရန်
1. ဒီ ZIP ကို extract လုပ်ပါ။
2. `Peko_Paw_Render_Ready` folder ရဲ့ အတွင်းက file/folder အားလုံးကို GitHub repository ရဲ့ root မှာ တင်ပါ။ Dockerfile, render.yaml, composer.json တို့ repository root မှာ ရှိရပါမယ်။
3. `.env` ကို GitHub သို့ မတင်ပါနှင့်။ ဒီ ZIP မှာ `.env` ကို လုံခြုံရေးအတွက် ဖယ်ထားပြီးသားပါ။

## 2. Render သို့ Deploy
1. Render Dashboard ကို ဖွင့်ပါ။
2. **New + → Blueprint** ကို ရွေးပြီး GitHub repository ကို ချိတ်ပါ။ `render.yaml` ကို Render က ဖတ်ပါလိမ့်မယ်။
3. `APP_KEY`, `APP_URL` (Render ပေးတဲ့ public URL), `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `PEKOPAY_SECRET` တို့အတွက် တန်ဖိုးထည့်ပါ။
4. TiDB Cloud မှာပေးထားတဲ့ Host, Port, Database, Username, Password ကို သုံးပါ။ Serverless TiDB မှာ Port က ပုံမှန်အားဖြင့် 4000 ဖြစ်တတ်ပေမယ့် TiDB connection details မှာ ပြထားတဲ့ Port ကို အတည်ပြုပါ။
5. `APP_KEY` အတွက် PHP 8.4 / Composer install လုပ်ထားတဲ့ local environment မှာ `php artisan key:generate --show` ကို run လုပ်ပြီး ထွက်လာတဲ့ `base64:...` value ကို Render မှာ ထည့်ပါ။ မဟုတ်ရင် `php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"` နဲ့လည်း generate လုပ်နိုင်ပါတယ်။
6. Deploy ကို စောင့်ပါ။ Health check က `/up` ကို စစ်ပါလိမ့်မယ်။
7. Deploy ပြီးရင် Render ကပေးတဲ့ `https://...onrender.com` URL ကို `APP_URL` မှာ ထည့်ပြီး save/redeploy လုပ်ပါ။

## 3. TiDB Cloud Environment Variables
- `DB_CONNECTION=mysql`
- `DB_HOST` = TiDB Cloud endpoint (protocol မပါဘဲ hostname သာ)
- `DB_PORT` = TiDB Cloud ကပေးထားတဲ့ port (များသောအားဖြင့် 4000)
- `DB_DATABASE` = သင့် database name
- `DB_USERNAME` = TiDB username
- `DB_PASSWORD` = TiDB password
- `MYSQL_ATTR_SSL_CA=/var/www/html/isrgrootx1.pem`
- `DB_PERSISTENT=false`

`isrgrootx1.pem` ကို project ထဲမှာ ပါပြီးသားဖြစ်လို့ Docker image ထဲ copy လုပ်ထားပါတယ်။ TiDB Cloud connection page မှာ CA certificate အခြားတစ်ခုကို အတိအကျ သတ်မှတ်ပေးထားရင် အဲဒီ provider instruction ကို ဦးစားပေးပါ။

## 4. Database Schema
ဒီ project မှာ `database/pet_paradise.sql` ပါရှိပါတယ်။ သင့် TiDB Cloud database ထဲမှာ schema/data ရှိပြီးသားဆိုရင် ထပ် import မလုပ်ပါနှင့်။ မရှိသေးရင် TiDB Cloud SQL Editor သို့မဟုတ် MySQL client ကနေ SQL file ကို import လုပ်ပါ။

**သတိ:** `migrate:fresh` သို့မဟုတ် SQL file ကို ထပ် import လုပ်ခြင်းက ရှိပြီးသား data ကို ဖျက်/ပြန်တည်ဆောက်နိုင်ပါတယ်။ Backup မရှိဘဲ မလုပ်ပါနှင့်။ Container start မှာ migration ကို အလိုအလျောက် မ run အောင် ရည်ရွယ်ထားပါတယ်။

## 5. Presentation မတိုင်ခင် စမ်းသပ်ရန်
- Home, Shop, Spa, Hotel pages ဖွင့်ကြည့်ပါ။
- Login / Register စမ်းပါ။
- Admin login နဲ့ dashboard စမ်းပါ။
- Cart / order / booking flow စမ်းပါ။
- Payment ကို sandbox mode နဲ့ စမ်းပါ။ Real payment မဟုတ်ပါ။
- TiDB Cloud မှာ user/order/booking records ရေးသွင်းနိုင်ကြောင်း စစ်ပါ။

## Render Free Plan မှတ်ချက်
- Free web service က idle ဖြစ်ရင် sleep ဖြစ်နိုင်ပြီး ပြန်ဖွင့်ချိန်မှာ cold start ကြာနိုင်ပါတယ်။ Presentation မတိုင်ခင် URL ကို အရင်ဖွင့်ထားပါ။
- Free instance ရဲ့ local filesystem က persistent storage မဟုတ်ပါ။ ZIP မှာပါပြီးသား `public/storage` ပုံတွေကို deploy image ထဲမှာ တွေ့ရပေမယ့် နောက်ပိုင်း admin က upload လုပ်တဲ့ ပုံ/ဖိုင်အသစ်တွေကို Render local disk မှာ အမြဲတမ်းသိမ်းထားလို့ မရနိုင်ပါ။
- User-uploaded media အတွက် persistent object storage လိုအပ်နိုင်ပါတယ်။
- Free tier ရဲ့ limits နဲ့ availability က အချိန်နဲ့အမျှ ပြောင်းနိုင်ပါတယ်။

## Security
- `.env` ကို GitHub မတင်ပါနှင့်။ Render Environment Variables မှာ secrets ထည့်ပါ။
- မူရင်း ZIP ထဲမှာ `.env` ပါခဲ့တဲ့အတွက် DB password, APP_KEY, mail password စတဲ့ အမှန်တကယ်အသုံးပြုနေတဲ့ credentials တွေဖြစ်ပါက rotate/change လုပ်ပါ။
- `APP_DEBUG=false` ကို production မှာ ဆက်ထားပါ။
