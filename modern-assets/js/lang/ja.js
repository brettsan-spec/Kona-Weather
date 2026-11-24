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
});
