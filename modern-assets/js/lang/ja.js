/* =============================================================================
   modern-assets/js/lang/ja.js  —  Japanese (日本語)
   Loaded by i18n-early.js only when the page language is Japanese. Each line is  'English text': '日本語',
   the English must match the page exactly (it is the key). {p}, {n} etc. are filled in by the page. Anything not listed
   here simply shows in English, so a missing line never breaks the page. Edit freely to improve the wording.
   DECLARES (0): adds to I18N (i18n-early.js)
   ============================================================================= */
Object.assign(I18N, {
  // ---- page title, header ----
  '{p} Weather': '{p}の天気',
  'Fujisato': '藤里町', 'Akita': '秋田県', 'Japan': '日本', ', ': '、',
  'See your local weather': 'あなたの地域の天気を見る', 'Change place': '場所を変更',
  'Demo data': 'デモデータ', 'Live': 'ライブ', 'Estimated': '推定', 'Unavailable': '取得できません',
  'Estimated from computer weather models (Open-Meteo) for this area, not measured by a weather station.': 'この地域のコンピューター気象モデル（Open-Meteo）による推定値で、気象観測所の実測値ではありません。',
  'Quakes…': '地震情報…',
  'Theme': 'テーマ', 'Dark': 'ダーク', 'Light': 'ライト',
  'Current time in {p}. Hover or focus to switch between 12 and 24 hour display.': '{p}の現在時刻。ポイントまたはフォーカスで12時間・24時間表示を切り替え。',
  'Temperature unit. Hover or focus to choose.': '温度の単位。ポイントまたはフォーカスで選択。',
  'Wind unit. Hover or focus to choose.': '風速の単位。ポイントまたはフォーカスで選択。',
  'Pressure unit. Hover or focus to choose.': '気圧の単位。ポイントまたはフォーカスで選択。',
  'Theme. Hover or focus to choose light or dark.': 'テーマ。ポイントまたはフォーカスでライト・ダークを選択。',
  'Language. Hover or focus to choose.': '言語。ポイントまたはフォーカスで選択。',
  'Weather for {p} is estimated from computer weather models (Open-Meteo) for the surrounding area, not measured by a weather station.':
    '{p}の天気は、気象観測所の実測値ではなく、周辺地域のコンピューター気象モデル（Open-Meteo）による推定値です。',
  'just now': 'たった今', '{n} min ago': '{n}分前', '{n} h ago': '{n}時間前', '{n} d ago': '{n}日前',

  // ---- hero ----
  'Now in {p}': '{p}の現在', 'Current conditions': '現在の天気',
  'Feels like': '体感温度', '• Dew point': '• 露点', '• Humidity': '• 湿度', 'High': '最高', 'Low': '最低',
  'Preview weather animations (click to choose)': '天気アニメーションのプレビュー（クリックで選択）',
  'Preview weather animations': '天気アニメーションのプレビュー', 'Close preview menu': 'プレビューメニューを閉じる',
  'Live conditions': '現在の実況', 'Sky': '空', 'Rain & storms': '雨と嵐', 'Winter': '冬', 'Air & heat': '大気と暑さ', '(preview)': '（プレビュー）',
  'Sunny': '晴れ', 'Clear': '晴れ', 'Partly sunny': '晴れ時々曇り', 'Partly cloudy': '晴れ時々曇り', 'Overcast': '曇り',
  'Windy': '風が強い', 'Very windy': '非常に風が強い', 'Fog': '霧', 'Dense fog': '濃霧', 'Haze': 'もや', 'Dust': 'ちり', 'Heat': '暑さ', 'Frost': '霜',
  'Drizzle': '霧雨', 'Light rain': '小雨', 'Rain': '雨', 'Heavy rain': '大雨', 'Thunderstorm': '雷雨', 'Heavy thunderstorm': '激しい雷雨',
  'Thunderstorm with hail': 'ひょうを伴う雷雨', 'Hail': 'ひょう', 'Snow': '雪', 'Light snow': '小雪', 'Heavy snow': '大雪', 'Blizzard': '吹雪',
  'Blowing snow': '地吹雪', 'Sleet': 'みぞれ', 'Freezing rain': '着氷性の雨', 'Light freezing rain': '弱い着氷性の雨', 'Heavy freezing rain': '強い着氷性の雨',
  // weather words from the model data (wx.php) for visitor places
  'Clear sky': '快晴', 'Mainly clear': 'おおむね晴れ', 'Freezing fog': '着氷性の霧', 'Light drizzle': '弱い霧雨', 'Heavy drizzle': '強い霧雨',
  'Light freezing drizzle': '弱い着氷性の霧雨', 'Freezing drizzle': '着氷性の霧雨', 'Snow grains': '霧雪', 'Light rain showers': '弱いにわか雨',
  'Rain showers': 'にわか雨', 'Heavy rain showers': '強いにわか雨', 'Snow showers': 'にわか雪', 'Heavy snow showers': '強いにわか雪',
  'Thunderstorm with heavy hail': '大粒のひょうを伴う雷雨',

  // ---- forecast card heading ----
  'Forecast & radar': '予報とレーダー',

  // ---- wind ----
  'Wind': '風', 'Modern': 'モダン', 'Simple': 'シンプル', 'Now': '現在', 'Average': '平均', 'Gust': '突風',
  'Peak gust today': '今日の最大瞬間風速', 'Wind run today': '今日の風程', 'Beaufort': 'ビューフォート風力',
  'Compass style. Hover or focus to choose Modern or Simple.': 'コンパスのスタイル。ポイントまたはフォーカスでモダン・シンプルを選択。',
  'Wind direction compass': '風向コンパス', 'Beaufort force, taken from the average wind speed': '平均風速から求めたビューフォート風力',
  'Beaufort {n}: {name}': 'ビューフォート風力{n}：{name}',
  'Calm': '静穏', 'Light air': '至軽風', 'Light breeze': '軽風', 'Gentle breeze': '軟風', 'Moderate breeze': '和風', 'Fresh breeze': '疾風',
  'Strong breeze': '雄風', 'Near gale': '強風', 'Gale': '疾強風', 'Strong gale': '大強風', 'Storm': '全強風', 'Violent storm': '暴風', 'Hurricane force': '颶風',

  // ---- barometer ----
  'Barometer': '気圧', '12 h low': '12時間の最低', '12 h high': '12時間の最高', 'Rising': '上昇', 'Falling': '下降', 'Steady': '横ばい',

  // ---- rain & sunshine ----
  'Rain & sunshine': '雨と日照', 'Rate': '降水強度', 'Peak rate today': '今日の最大降水強度', 'This month': '今月', 'This year': '今年',
  'sunshine hours today': '時間（今日の日照時間）',

  // ---- UV & solar (uv| = the UV index category, not the hero's "Low" / "High") ----
  'UV & solar': '紫外線と日射', "Today's peak": '今日の最大', 'Peak today': '今日の最大', '• Theoretical max': '• 理論上の最大',
  'uv|Low': '弱い', 'uv|Moderate': '中程度', 'uv|High': '強い', 'uv|Very high': '非常に強い', 'uv|Extreme': '極端に強い',

  // ---- card headings and labels elsewhere on the page (their contents follow in later stages) ----
  'Astronomy & space': '天文と宇宙', '% illuminated': '% 輝面', 'Rise': '出', 'Set': '入り', 'Sun position': '太陽の位置',
  'Current phase of the moon': '現在の月相', 'Aurora: checking…': 'オーロラ：確認中…', 'Meteors: —': '流星群：—',
  'Checking NOAA space-weather data…': 'NOAAの宇宙天気データを確認中…',
  'Last 24 hours': '過去24時間', 'Wind rose': '風配図', 'where the wind blows from': '風が吹いてくる方向',
  'Local Airport Information': '最寄り空港の情報', 'Local airport information': '最寄り空港の情報', 'Loading airport weather…': '空港の気象情報を読み込み中…',
  'Other airport: ICAO, IATA or name': '他の空港：ICAO・IATAコードまたは名前',
  'Look up another airport by ICAO code, IATA code or name': '他の空港をICAO・IATAコードまたは名前で検索', 'Matching airports': '該当する空港',
  'History & comparison': '履歴と比較', 'History and comparison': '履歴と比較', 'Period': '期間', 'Comparison': '比較',
  'Last 30 days': '過去30日間', 'Last 90 days': '過去90日間', 'Year to date': '今年の累計', 'Last 12 months': '過去12か月', 'Last 5 years': '過去5年間',
  'All time': '全期間', 'Custom range…': '期間を指定…', 'No comparison': '比較なし', 'Compare with same period last year': '前年同期と比較',
  'Compare with previous period': '前の期間と比較',
  'Totals, records & average year': '合計・記録・平年', 'Totals and records': '合計と記録', 'Recent earthquakes': '最近の地震',

  // ---- footer ----
  'Updated': '更新', 'Data:': 'データ：', 'Davis Vantage Pro2 station (CumulusMX) ·': 'Davis Vantage Pro2 観測所（CumulusMX）·',
  '; history from Copernicus ERA5': '；過去データ：Copernicus ERA5', '· Radar by': '· レーダー：', '· Place names': '· 地名：',
  'Privacy: this site sets no cookies and does no tracking. Your settings and any place you choose are kept only in your own browser; locations are rounded (to about 1 to 10 km) before any weather service is asked, and to prevent abuse a scrambled form of your internet address is kept for one day. The embedded Windy radar map is a separate service with its own privacy policy.':
    'プライバシー：このサイトはクッキーを使わず、追跡も行いません。設定と選んだ場所はお使いのブラウザー内にのみ保存されます。位置は気象サービスに問い合わせる前に約1〜10kmに丸められ、不正利用を防ぐため、IPアドレスを変換した値を1日だけ保存します。埋め込みのWindyレーダー地図は別のサービスで、独自のプライバシーポリシーがあります。',

  // ---- place picker ----
  'Choose a place': '場所を選ぶ', 'Search for a town or city, or use your location.': '市区町村を検索するか、現在地を使ってください。',
  'Town or city…': '市区町村…', 'Search for a town or city': '市区町村を検索', 'Matching places': '該当する場所',
  'Use my location': '現在地を使う', 'Back to {p} station': '{p}観測所に戻る', 'Copy link to this place': 'この場所へのリンクをコピー',
  'Link copied': 'リンクをコピーしました', 'Copy this link:': 'このリンクをコピーしてください：', 'Your location': '現在地',
  'Your exact location is never stored: it is rounded to about 5 km before the place is looked up.': '正確な位置は保存されません。場所を調べる前に約5kmに丸めています。',
  'Searching…': '検索中…', 'Search is unavailable right now. Please try again in a minute.': '現在検索できません。少し待ってからもう一度お試しください。',
  'No places found. Try the town name in another spelling, or a bigger town nearby.': '見つかりませんでした。別の表記か、近くの大きな町で試してください。',
  'Looking up the time zone…': 'タイムゾーンを確認中…',
  'That place could not be looked up right now. Please try again in a minute.': 'この場所は今は調べられません。少し待ってからもう一度お試しください。',
  'Your browser only shares your location with secure (https://) pages. Please search for your town instead.': 'ブラウザーは安全な（https://）ページにしか位置情報を渡しません。市区町村を検索してください。',
  'Finding your location…': '現在地を確認中…',
  'Location sharing was turned off for this page. You can allow it in the browser, or search for your town.': 'このページでは位置情報の共有がオフになっています。ブラウザーで許可するか、市区町村を検索してください。',
  'Your location could not be found. Please search for your town instead.': '現在地が見つかりませんでした。市区町村を検索してください。',

  // ======== stage 7b ========
  // ---- forecast card ----
  'Forecast unavailable right now.': '現在、予報を取得できません。', 'Forecast': '予報',
  'Chance of precipitation: {v}': '降水確率：{v}', 'Snowfall: {v}': '降雪量：{v}', 'Precipitation: {v}': '降水量：{v}',
  'Click for the hourly breakdown': 'クリックで1時間ごとの予報', '{h} AM': '午前{h}時', '{h} PM': '午後{h}時',
  ' · snow {v}': ' · 雪 {v}', ' · wind {v}': ' · 風 {v}', ', gust {v}': '、突風 {v}', 'Temperature: {v}': '気温：{v}', 'Wind: {v}': '風：{v}',
  'Loading hourly forecast…': '1時間ごとの予報を読み込み中…', 'Hourly forecast unavailable right now.': '現在、1時間ごとの予報を取得できません。',
  'No hourly data left for this day.': 'この日の残りの時間のデータはありません。',
  'Hourly temperature, chance of precipitation and wind': '1時間ごとの気温・降水確率・風',
  'Orange line: temperature (°{t}) · blue bars and % : chance of precipitation · small number under it: expected rain ({r}) · grey line and numbers (every 3 h): wind ({w}, own scale) · dashed: gusts · tap or hover an hour for all values':
    'オレンジの線：気温（°{t}）· 青い棒と％：降水確率 · その下の小さい数字：予想降水量（{r}）· 灰色の線と数字（3時間ごと）：風（{w}、別の目盛り）· 破線：突風 · 時間をタップまたはポイントするとすべての値を表示',
  '{d} · hourly': '{d} · 1時間ごと', 'Close hourly forecast': '1時間ごとの予報を閉じる',
  // Xweather's coded weather (forecast cards and hours): wxw| weather, wxi| intensity, wxv| coverage ({w} = the weather), wxc| clouds
  'wxw|R': '雨', 'wxw|RW': 'にわか雨', 'wxw|L': '霧雨', 'wxw|ZL': '着氷性の霧雨', 'wxw|ZR': '着氷性の雨', 'wxw|S': '雪', 'wxw|SW': 'にわか雪',
  'wxw|RS': 'みぞれ', 'wxw|SI': 'みぞれ', 'wxw|WM': '雪まじりのみぞれ', 'wxw|IP': '凍雨', 'wxw|A': 'ひょう', 'wxw|T': '雷雨', 'wxw|F': '霧',
  'wxw|ZF': '着氷性の霧', 'wxw|IF': '氷霧', 'wxw|BR': 'もや', 'wxw|H': '煙霧', 'wxw|K': '煙', 'wxw|BD': '砂じん', 'wxw|BN': '砂じん',
  'wxw|BS': '地吹雪', 'wxw|BY': 'しぶき', 'wxw|ZY': '着氷性のしぶき', 'wxw|FR': '霜', 'wxw|IC': '細氷', 'wxw|VA': '火山灰', 'wxw|WP': '竜巻',
  'wxw|UP': '降水',
  'wxi|VL': 'ごく弱い', 'wxi|L': '弱い', 'wxi|H': '強い', 'wxi|VH': '非常に強い',
  'wxv|AR': '所により{w}', 'wxv|BR': '一時{w}', 'wxv|C': '{w}の可能性', 'wxv|D': '{w}', 'wxv|FQ': 'たびたび{w}', 'wxv|IN': '断続的に{w}',
  'wxv|IS': '局地的に{w}', 'wxv|L': '{w}の見込み', 'wxv|NM': '多くの所で{w}', 'wxv|O': '時々{w}', 'wxv|PA': '所により{w}', 'wxv|PD': '時々{w}',
  'wxv|S': 'わずかに{w}の可能性', 'wxv|SC': '所により{w}', 'wxv|VC': '付近で{w}', 'wxv|WD': '広い範囲で{w}',
  'wxc|CL': '晴れ', 'wxc|FW': 'おおむね晴れ', 'wxc|SC': '晴れ時々曇り', 'wxc|BK': 'おおむね曇り', 'wxc|OV': '曇り',
  // the station's CumulusMX (Davis) forecast sentences
  'Mostly clear and cooler.': 'おおむね晴れ、気温は下がる。', 'Mostly clear with little temperature change.': 'おおむね晴れ、気温の変化は小さい。',
  'Mostly clear for 12 hours with little temperature change.': '12時間はおおむね晴れ、気温の変化は小さい。',
  'Mostly clear for 12 to 24 hours and cooler.': '12〜24時間はおおむね晴れ、気温は下がる。',
  'Mostly clear for 12 to 24 hours with little temperature change.': '12〜24時間はおおむね晴れ、気温の変化は小さい。',
  'Mostly clear and warmer.': 'おおむね晴れ、気温は上がる。',
  'Partly cloudy and cooler.': '晴れ時々曇り、気温は下がる。', 'Partly cloudy with little temperature change.': '晴れ時々曇り、気温の変化は小さい。',
  'Partly cloudy and warmer.': '晴れ時々曇り、気温は上がる。', 'Partly cloudy, increasing clouds with little temperature change.': '晴れ時々曇り、雲が増え、気温の変化は小さい。',
  'Mostly cloudy and cooler.': 'おおむね曇り、気温は下がる。', 'Mostly cloudy with little temperature change.': 'おおむね曇り、気温の変化は小さい。',
  'Mostly cloudy and warmer.': 'おおむね曇り、気温は上がる。',
  'Increasing clouds and warmer.': '雲が増え、気温は上がる。', 'Increasing clouds with little temperature change.': '雲が増え、気温の変化は小さい。',
  'Increasing clouds and cooler.': '雲が増え、気温は下がる。', 'Clearing and cooler.': '晴れてきて、気温は下がる。',
  'Clearing, cooler and windy.': '晴れてきて、気温が下がり風が強まる。', 'Little temperature change.': '気温の変化は小さい。',
  'Precipitation possible within 48 hours.': '48時間以内に降水の可能性。', 'Precipitation possible within 24 to 48 hours.': '24〜48時間以内に降水の可能性。',
  'Precipitation possible within 12 to 24 hours.': '12〜24時間以内に降水の可能性。', 'Precipitation possible within 6 to 12 hours.': '6〜12時間以内に降水の可能性。',
  'Precipitation possible within 6 to 12 hours, possibly heavy at times.': '6〜12時間以内に降水の可能性、時々強く降るおそれ。',
  'Precipitation possible within 12 hours, possibly heavy at times.': '12時間以内に降水の可能性、時々強く降るおそれ。',
  'Precipitation possible within 6 hours.': '6時間以内に降水の可能性。',
  'Precipitation likely, possibly heavy at times.': '降水の見込み、時々強く降るおそれ。',
  'Precipitation continuing, possibly heavy at times.': '降水が続き、時々強く降るおそれ。',
  'Precipitation ending within 6 hours.': '6時間以内に降水は止む見込み。', 'Precipitation ending within 12 hours.': '12時間以内に降水は止む見込み。',
  'Precipitation ending in 12 to 24 hours.': '12〜24時間で降水は止む見込み。',
  'Precipitation, possibly heavy at times and ending within 12 hours.': '降水、時々強く降るおそれ。12時間以内に止む見込み。',
  'Windy.': '風が強い。', 'Increasing winds.': '風が強まる。',
  'Windy with possible wind shift to the W, NW, or N.': '風が強く、西〜北寄りに変わる可能性。',
  'Windy with possible wind shift to the W, SW, or S.': '風が強く、西〜南寄りに変わる可能性。',
  'Possible wind shift to the W, NW, or N.': '西〜北寄りに風向きが変わる可能性。', 'Possible wind shift to the W, SW, or S.': '西〜南寄りに風向きが変わる可能性。',
  'FORECAST REQUIRES 3 HOURS OF RECENT DATA': '予報には直近3時間のデータが必要です',

  // ---- outlook chips ----
  'Road surface forecast for your chosen road, next 24 h (Xweather).': '選んだ道路の路面予報、今後24時間（Xweather）。',
  'Lowest surface temperature {v} around {h}.': '路面温度の最低は{h}ごろ{v}。',
  'Dry, moist, wet, slush, snow or ice are modelled states, not observations.': '乾燥・湿潤・濡れ・シャーベット・積雪・凍結はモデルによる推定で、観測値ではありません。',
  'Icy roads': '路面凍結', 'Snow on roads': '路面積雪', 'Slush on roads': '路面シャーベット', '{w} now': '{w}（現在）', '{w} from {h}': '{h}から{w}',
  'Roads {c}': '路面：{c}', 'road|dry': '乾燥', 'road|moist': '湿潤', 'road|wet': '濡れ', 'road|slush': 'シャーベット', 'road|snow': '積雪', 'road|ice': '凍結',
  ' · low {v}': ' · 最低 {v}',
  'Expected in the next hour: {a}, peak {b}/h.': '今後1時間の予想：{a}、最大 {b}/h。',
  'Station rain sensor for "now"': '「現在」は観測所の雨量計', 'Model estimate for "now"': '「現在」はモデルの推定',
  '; Xweather minute-by-minute nowcast for the next hour': '、今後1時間はXweatherの分単位ナウキャスト',
  ' (not requested while no rain is near)': '（近くに雨がないときは取得しません）',
  '; the hourly forecast (chance of precipitation 50% or more) for later.': '、その後は1時間ごとの予報（降水確率50%以上）。',
  'Snowing now': '雪が降っています', 'Drizzling now': '霧雨が降っています', 'Raining now': '雨が降っています',
  ' · eases in ~{n} min': ' · 約{n}分で弱まる', ' · lasting past the hour': ' · 1時間以上続く', ' · easing about {h}': ' · {h}ごろ弱まる',
  '{w} in ~{n} min': '約{n}分後に{w}', ' · about {n} min': ' · 約{n}分間',
  ' · {w} likely from {h} ({p}%)': ' · {h}から{w}の可能性（{p}%）', 'No rain in the next hour': '今後1時間は雨なし',
  '{w} likely this hour ({p}%)': 'この1時間に{w}の可能性（{p}%）', '{w} likely from {h} ({p}%)': '{h}から{w}の可能性（{p}%）',
  'No rain expected for {n} h': '{n}時間は雨の予報なし',
  'aq|Good': '良い', 'aq|Moderate': '普通', 'aq|Unhealthy for sensitive groups': '敏感な人に悪影響', 'aq|Unhealthy': '健康に悪い',
  'aq|Very unhealthy': '非常に健康に悪い', 'aq|Hazardous': '危険',
  'Air quality (modelled, {s}): AQI {n}': '大気質（モデル推定、{s}）：AQI {n}', ', ozone {n} ppb': '、オゾン {n} ppb', 'Air quality {n} · {c}': '大気質 {n} · {c}',
  'Closest lightning strike in the last 5 minutes within 50 km (Xweather)': '過去5分間・50km以内で最も近い落雷（Xweather）',
  'Lightning {d} {dir}': '落雷 {d} {dir}', 'Thunder is possible, so lightning is being watched (checked every 5 minutes)': '雷の可能性があるため落雷を監視しています（5分ごとに確認）',
  'No lightning within {d}': '{d}以内に落雷なし',

  // ---- history, records, wind rose, date picker ----
  'Temp': '気温', 'Pressure': '気圧', 'Solar': '日射', 'Humidity': '湿度', 'Temp range': '気温の幅', 'Peak gust': '最大瞬間風速', 'Sunshine': '日照',
  'Wind run': '風程', 'Today': '今日', '7 days': '7日間', '30 days': '30日間', '12 months': '12か月', 'Selected period': '選択した期間',
  'Rain this month': '今月の雨量', 'Rain this year': '今年の雨量', 'Sunshine this month': '今月の日照', 'Sunshine this year': '今年の日照',
  'Hottest day': '最も暑い日', 'Coldest day': '最も寒い日', 'Highest gust': '最大瞬間風速', 'Wettest day': '最も雨の多い日',
  'Average year: temperature': '平年：気温', 'Average year: rain': '平年：雨量', 'Average year: sunshine': '平年：日照', 'Average year: wet days': '平年：雨の日',
  'days': '日', '{a}–{b}, {n} years': '{a}〜{b}年、{n}年間', '{a} only': '{a}年のみ', '{n} dry days · {s}': '雨の降らない日 {n}日 · {s}',
  'History unavailable right now': '現在、履歴を取得できません', 'Model estimates for the area': 'この地域のモデル推定値',
  ' · records since {y}': ' · {y}年以降の記録', ' (more years are added over time)': '（過去の年は順次追加されます）',
  ' · some older years are still being added': ' · 過去の年を追加中', 'No data for this period': 'この期間のデータはありません',
  ' (comparison {v})': '（比較 {v}）', '{a} to {b}': '{a}〜{b}', '{n} history': '{n}の履歴', 'monthly': '月別', 'daily': '日別',
  '{v} vs comparison': '比較との差 {v}', 'Average temp': '平均気温', 'Highest': '最高', 'Lowest': '最低', 'Rain total': '雨量合計',
  'CALM': '静穏', 'Share of readings today, all speeds': '今日の観測の割合（全風速）', "Model estimate: each day's prevailing wind": 'モデル推定：各日の卓越風',
  'Wind history unavailable right now': '現在、風の履歴を取得できません',
  'Last 7 days': '過去7日間', 'Choose a start and end date': '開始日と終了日を選択', 'Earlier months': '前の月', 'Later months': '次の月',
  'Cancel': 'キャンセル', 'Apply': '適用', 'Start': '開始', 'End': '終了', 'pick an end date': '終了日を選択',
  '{n} days': '{n}日間', '{n} day': '{n}日間',
});
