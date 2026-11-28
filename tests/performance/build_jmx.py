"""Generator rencana uji JMeter untuk MBS Booking (NFR-PERF-01/02/03).

Menghasilkan tests/performance/mbs-load-test.jmx. Semua angka beban dibaca
dari properti JMeter (-J...) sehingga satu file .jmx dipakai untuk load,
stress, dan soak test. Jalankan:  python build_jmx.py

Profil beban (per thread group "browse"):
  - VU dibagi rata ke STAGES thread group.
  - Semua grup ramp-up bersama selama ${rampup} detik  -> ramp-up linear.
  - Grup ke-i berhenti pada rampup + hold + rampdown * i/(STAGES-1)
    -> ramp-down bertahap (20% VU berhenti tiap rampdown/4 detik).
"""
from pathlib import Path
from xml.sax.saxutils import escape

STAGES = 5
OUT = Path(__file__).with_name("mbs-load-test.jmx")


def P(name, default):
    return "${__P(%s,%s)}" % (name, default)


def prop(kind, name, value):
    return f'<{kind}Prop name="{name}">{escape(str(value))}</{kind}Prop>'


def http(label, method, path, params=None, follow=False, comment=""):
    args = ""
    for k, v in (params or []):
        args += f"""
            <elementProp name="{escape(k)}" elementType="HTTPArgument">
              <boolProp name="HTTPArgument.always_encode">true</boolProp>
              <stringProp name="Argument.value">{escape(v)}</stringProp>
              <stringProp name="Argument.metadata">=</stringProp>
              <boolProp name="HTTPArgument.use_equals">true</boolProp>
              <stringProp name="Argument.name">{escape(k)}</stringProp>
            </elementProp>"""
    return f"""
        <HTTPSamplerProxy guiclass="HttpTestSampleGui" testclass="HTTPSamplerProxy" testname="{escape(label)}">
          <stringProp name="TestPlan.comments">{escape(comment)}</stringProp>
          <elementProp name="HTTPsampler.Arguments" elementType="Arguments">
            <collectionProp name="Arguments.arguments">{args}
            </collectionProp>
          </elementProp>
          <stringProp name="HTTPSampler.path">{escape(path)}</stringProp>
          <stringProp name="HTTPSampler.method">{method}</stringProp>
          <boolProp name="HTTPSampler.follow_redirects">{str(follow).lower()}</boolProp>
          <boolProp name="HTTPSampler.auto_redirects">false</boolProp>
          <boolProp name="HTTPSampler.use_keepalive">true</boolProp>
          <boolProp name="HTTPSampler.postBodyRaw">false</boolProp>
        </HTTPSamplerProxy>"""


def regex(refname, pattern):
    return f"""
          <RegexExtractor guiclass="RegexExtractorGui" testclass="RegexExtractor" testname="Ekstrak {refname}">
            <stringProp name="RegexExtractor.useHeaders">false</stringProp>
            <stringProp name="RegexExtractor.refname">{refname}</stringProp>
            <stringProp name="RegexExtractor.regex">{escape(pattern)}</stringProp>
            <stringProp name="RegexExtractor.template">$1$</stringProp>
            <stringProp name="RegexExtractor.default">TOKEN_NOT_FOUND</stringProp>
            <stringProp name="RegexExtractor.match_number">1</stringProp>
          </RegexExtractor>
          <hashTree/>"""


def assert_code(code, contains=None, field="Assertion.response_code"):
    out = f"""
          <ResponseAssertion guiclass="AssertionGui" testclass="ResponseAssertion" testname="Kode HTTP {code}">
            <collectionProp name="Asserion.test_strings"><stringProp name="0">{code}</stringProp></collectionProp>
            <stringProp name="Assertion.test_field">Assertion.response_code</stringProp>
            <boolProp name="Assertion.assume_success">false</boolProp>
            <intProp name="Assertion.test_type">8</intProp>
          </ResponseAssertion>
          <hashTree/>"""
    if contains:
        out += f"""
          <ResponseAssertion guiclass="AssertionGui" testclass="ResponseAssertion" testname="Isi memuat pola">
            <collectionProp name="Asserion.test_strings"><stringProp name="0">{escape(contains)}</stringProp></collectionProp>
            <stringProp name="Assertion.test_field">{field}</stringProp>
            <boolProp name="Assertion.assume_success">false</boolProp>
            <intProp name="Assertion.test_type">2</intProp>
          </ResponseAssertion>
          <hashTree/>"""
    return out


def think():
    # Timer JMeter dieksekusi SEBELUM sampler induknya (jeda "membaca/mengisi" sebelum aksi).
    return f"""
        <UniformRandomTimer guiclass="UniformRandomTimerGui" testclass="UniformRandomTimer" testname="Think time">
          <stringProp name="ConstantTimer.delay">{P('think_min', 1000)}</stringProp>
          <stringProp name="RandomTimer.range">{P('think_range', 2000)}</stringProp>
        </UniformRandomTimer>
          <hashTree/>"""


def with_children(sampler, children):
    return sampler + "\n        <hashTree>" + children + "\n        </hashTree>"


def sampler_block(sampler, *children):
    return with_children(sampler, "".join(children))


TOKEN_RE = r'name="_token" value="([^"]+)"'
META_RE = r'<meta name="csrf-token" content="([^"]+)"'


def browse_flow():
    s = ""
    s += sampler_block(http("01 GET /login", "GET", "/login"),
                       regex("csrf", TOKEN_RE), assert_code(200, 'name="_token"', "Assertion.response_data"))
    s += sampler_block(
        http("02 POST /login", "POST", "/login",
             [("_token", "${csrf}"), ("email", "${email}"), ("password", "${password}")]),
        assert_code(302, "Location: .*?/dashboard", "Assertion.response_headers"), think())
    s += sampler_block(http("03 GET /dashboard", "GET", "/dashboard"),
                       assert_code(200), regex("csrf", META_RE))
    s += sampler_block(http("04 GET /peminjamans", "GET", "/peminjamans"), assert_code(200), think())
    s += sampler_block(http("05 GET /peminjamans/create", "GET", "/peminjamans/create"),
                       assert_code(200, 'name="asset_id"', "Assertion.response_data"),
                       regex("csrf", META_RE), think())
    s += sampler_block(http("06 POST /logout", "POST", "/logout", [("_token", "${csrf}")]),
                       assert_code(302, "Location: .*?/login", "Assertion.response_headers"), think())
    return s


def booking_flow():
    pre = """
          <JSR223PreProcessor guiclass="TestBeanGUI" testclass="JSR223PreProcessor" testname="Data booking acak">
            <stringProp name="scriptLanguage">groovy</stringProp>
            <stringProp name="cacheKey">true</stringProp>
            <stringProp name="script">def r = new Random()
def h = 7 + r.nextInt(8)
vars.put('b_asset', String.valueOf(1 + r.nextInt(7)))
vars.put('b_date', java.time.LocalDate.now().plusDays(3 + r.nextInt(60)).toString())
vars.put('b_start', String.format('%02d:00', h))
vars.put('b_end', String.format('%02d:30', h + 1))
vars.put('b_urg', String.valueOf(1 + r.nextInt(4)))</stringProp>
          </JSR223PreProcessor>
          <hashTree/>"""
    once = sampler_block(http("B1 GET /login", "GET", "/login"), regex("csrf", TOKEN_RE), assert_code(200))
    once += sampler_block(
        http("B2 POST /login", "POST", "/login",
             [("_token", "${csrf}"), ("email", "${email}"), ("password", "${password}")]),
        assert_code(302, "Location: .*?/dashboard", "Assertion.response_headers"))
    s = f"""
        <OnceOnlyController guiclass="OnceOnlyControllerGui" testclass="OnceOnlyController" testname="Login sekali"/>
        <hashTree>{once}
        </hashTree>"""
    pacing = f"""
          <ConstantTimer guiclass="ConstantTimerGui" testclass="ConstantTimer" testname="Pacing booking">
            <stringProp name="ConstantTimer.delay">{P('booking_pacing', 20000)}</stringProp>
          </ConstantTimer>
          <hashTree/>"""
    # pacing hanya menempel pada B3 (sekali per iterasi pengajuan)
    s += sampler_block(http("B3 GET /peminjamans/create", "GET", "/peminjamans/create"),
                       pacing, regex("csrf", META_RE), assert_code(200))
    s += sampler_block(
        http("B4 POST /peminjamans (ajukan booking)", "POST", "/peminjamans",
             [("_token", "${csrf}"), ("asset_id", "${b_asset}"), ("tgl_pakai", "${b_date}"),
              ("jam_mulai", "${b_start}"), ("jam_selesai", "${b_end}"),
              ("tujuan", "Uji beban JMeter - pengajuan otomatis"), ("urgensi_score", "${b_urg}")]),
        pre, assert_code(302, r"Location: .*?/peminjamans/\d+", "Assertion.response_headers"))
    return s


def thread_group(name, threads, duration, rampup, flow, cookie_clear=True, delay="0"):
    return f"""
      <ThreadGroup guiclass="ThreadGroupGui" testclass="ThreadGroup" testname="{escape(name)}">
        <stringProp name="ThreadGroup.on_sample_error">continue</stringProp>
        <elementProp name="ThreadGroup.main_controller" elementType="LoopController" guiclass="LoopControlPanel" testclass="LoopController">
          <intProp name="LoopController.loops">-1</intProp>
          <boolProp name="LoopController.continue_forever">false</boolProp>
        </elementProp>
        <stringProp name="ThreadGroup.num_threads">{escape(threads)}</stringProp>
        <stringProp name="ThreadGroup.ramp_time">{escape(rampup)}</stringProp>
        <boolProp name="ThreadGroup.scheduler">true</boolProp>
        <stringProp name="ThreadGroup.duration">{escape(duration)}</stringProp>
        <stringProp name="ThreadGroup.delay">{escape(delay)}</stringProp>
        <boolProp name="ThreadGroup.same_user_on_next_iteration">false</boolProp>
      </ThreadGroup>
      <hashTree>
        <CookieManager guiclass="CookiePanel" testclass="CookieManager" testname="Cookie Manager">
          <collectionProp name="CookieManager.cookies"/>
          <boolProp name="CookieManager.clearEachIteration">{str(cookie_clear).lower()}</boolProp>
          <boolProp name="CookieManager.controlledByThreadGroup">false</boolProp>
        </CookieManager>
        <hashTree/>{flow}
      </hashTree>"""


def build():
    groups = ""
    # Catatan: koma di dalam argumen fungsi JMeter harus di-escape, maka skrip groovy dibuat tanpa koma.
    def g(name, default):
        return f"((props.getProperty('{name}')?:'{default}') as int)"
    for i in range(STAGES):
        threads = ("${__groovy("
                   f"(int)Math.floor({g('users', 25)}*{i + 1}/{STAGES}) - (int)Math.floor({g('users', 25)}*{i}/{STAGES})"
                   ")}")
        duration = ("${__groovy("
                    f"{g('rampup', 60)} + {g('hold', 120)} + (int)({g('rampdown', 60)}*{i}/{STAGES - 1})"
                    ")}")
        groups += thread_group(f"VU Browse - tahap {i + 1}/{STAGES}", threads, duration,
                               P("rampup", 60), browse_flow())
    booking_dur = "${__groovy(" + f"{g('rampup', 60)} + {g('hold', 120)}" + ")}"
    groups += thread_group("VU Booking (pengajuan, dibatasi)", P("booking_users", 1), booking_dur, "1",
                           booking_flow(), cookie_clear=False, delay=P("booking_delay", 10))

    csv = """
      <CSVDataSet guiclass="TestBeanGUI" testclass="CSVDataSet" testname="Akun demo guru/staf">
        <stringProp name="filename">${__P(users_csv,users.csv)}</stringProp>
        <stringProp name="fileEncoding">UTF-8</stringProp>
        <stringProp name="variableNames">email,password</stringProp>
        <boolProp name="ignoreFirstLine">true</boolProp>
        <stringProp name="delimiter">,</stringProp>
        <boolProp name="quotedData">false</boolProp>
        <boolProp name="recycle">true</boolProp>
        <boolProp name="stopThread">false</boolProp>
        <stringProp name="shareMode">shareMode.all</stringProp>
      </CSVDataSet>
      <hashTree/>"""
    defaults = f"""
      <ConfigTestElement guiclass="HttpDefaultsGui" testclass="ConfigTestElement" testname="HTTP Request Defaults">
        <elementProp name="HTTPsampler.Arguments" elementType="Arguments">
          <collectionProp name="Arguments.arguments"/>
        </elementProp>
        <stringProp name="HTTPSampler.protocol">{P('protocol', 'http')}</stringProp>
        <stringProp name="HTTPSampler.domain">{P('host', '127.0.0.1')}</stringProp>
        <stringProp name="HTTPSampler.port">{P('port', 8124)}</stringProp>
        <stringProp name="HTTPSampler.contentEncoding">UTF-8</stringProp>
        <stringProp name="HTTPSampler.connect_timeout">10000</stringProp>
        <stringProp name="HTTPSampler.response_timeout">30000</stringProp>
        <stringProp name="HTTPSampler.implementation">HttpClient4</stringProp>
      </ConfigTestElement>
      <hashTree/>
      <HeaderManager guiclass="HeaderPanel" testclass="HeaderManager" testname="Header browser">
        <collectionProp name="HeaderManager.headers">
          <elementProp name="" elementType="Header">
            <stringProp name="Header.name">User-Agent</stringProp>
            <stringProp name="Header.value">Mozilla/5.0 (JMeter NFR test; MBS Booking)</stringProp>
          </elementProp>
          <elementProp name="" elementType="Header">
            <stringProp name="Header.name">Accept</stringProp>
            <stringProp name="Header.value">text/html,application/xhtml+xml</stringProp>
          </elementProp>
          <elementProp name="" elementType="Header">
            <stringProp name="Header.name">Accept-Language</stringProp>
            <stringProp name="Header.value">id-ID,id;q=0.9</stringProp>
          </elementProp>
        </collectionProp>
      </HeaderManager>
      <hashTree/>"""
    return f"""<?xml version="1.0" encoding="UTF-8"?>
<!-- DIHASILKAN oleh build_jmx.py - ubah generatornya, bukan file ini. -->
<jmeterTestPlan version="1.2" properties="5.0" jmeter="5.6.3">
  <hashTree>
    <TestPlan guiclass="TestPlanGui" testclass="TestPlan" testname="MBS Booking - NFR-PERF (load/stress/soak)">
      <stringProp name="TestPlan.comments">Properti: host, port, users, rampup, hold, rampdown, think_min, think_range, booking_users, booking_pacing, booking_delay, users_csv</stringProp>
      <boolProp name="TestPlan.functional_mode">false</boolProp>
      <boolProp name="TestPlan.serialize_threadgroups">false</boolProp>
      <elementProp name="TestPlan.user_defined_variables" elementType="Arguments">
        <collectionProp name="Arguments.arguments"/>
      </elementProp>
    </TestPlan>
    <hashTree>{defaults}{csv}{groups}
    </hashTree>
  </hashTree>
</jmeterTestPlan>
"""


if __name__ == "__main__":
    OUT.write_text(build(), encoding="utf-8")
    print(f"ditulis: {OUT}")
