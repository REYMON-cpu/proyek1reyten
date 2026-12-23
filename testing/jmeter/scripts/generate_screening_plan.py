import copy
import xml.etree.ElementTree as ET
from pathlib import Path

base = Path("testing/jmeter")
source = base / "plans/02_authenticated_endpoints.jmx"
target = base / "plans/04_screening_workflow.jmx"

tree = ET.parse(source)
root = tree.getroot()

def prop(parent, tag, name, value):
    node = ET.SubElement(parent, tag, {"name": name})
    node.text = str(value)
    return node

def setprop(parent, name, value, tag="stringProp"):
    node = parent.find(f"./*[@name='{name}']")
    if node is None:
        node = ET.SubElement(parent, tag, {"name": name})
    node.text = str(value)

def element(tag, name, gui):
    return ET.Element(tag, {
        "guiclass": gui,
        "testclass": tag,
        "testname": name,
        "enabled": "true"
    })

def add(parent, node):
    parent.append(node)
    return ET.SubElement(parent, "hashTree")

groups = list(root.iter("ThreadGroup"))
assert len(groups) == 2

owner = next(
    g for g in groups
    if g.get("testname") == "Owner Authentication"
)

doctor = next(
    g for g in groups
    if g.get("testname") == "Doctor Authentication"
)

parent = next(
    p for p in root.iter("hashTree")
    if doctor in list(p)
)

idx = list(parent).index(doctor)
parent.remove(list(parent)[idx + 1])
parent.remove(doctor)

owner_parent = next(
    p for p in root.iter("hashTree")
    if owner in list(p)
)

idx = list(owner_parent).index(owner)
group_tree = list(owner_parent)[idx + 1]

owner.set("testname", "GoPet Screening Integration")

samplers = list(group_tree.iter("HTTPSamplerProxy"))
assert len(samplers) == 3

samplers[0].set("testname", "JM13 - Owner Login Form")
samplers[1].set("testname", "JM14 - Owner Login POST")
samplers[2].set("testname", "JM15 - Screening Form")

template = copy.deepcopy(samplers[2])

idx = list(group_tree).index(samplers[2])
form_tree = list(group_tree)[idx + 1]

def csrf_extractor(parent):
    node = element(
        "HtmlExtractor",
        "Extract Current CSRF",
        "HtmlExtractorGui"
    )

    prop(node, "stringProp",
         "HtmlExtractor.refname", "csrf")

    prop(node, "stringProp",
         "HtmlExtractor.expr", "input[name=_token]")

    prop(node, "stringProp",
         "HtmlExtractor.attribute", "value")

    prop(node, "stringProp",
         "HtmlExtractor.match_number", "1")

    prop(node, "stringProp",
         "HtmlExtractor.default", "MISSING")

    add(parent, node)

def groovy(parent, name, script):
    node = element(
        "JSR223Assertion",
        name,
        "TestBeanGUI"
    )

    prop(node, "stringProp",
         "scriptLanguage", "groovy")

    prop(node, "stringProp",
         "cacheKey", "true")

    prop(node, "stringProp",
         "script", script)

    add(parent, node)

csrf_extractor(form_tree)

groovy(form_tree, "Validate Current CSRF", """
if (!vars.get('csrf') || vars.get('csrf') == 'MISSING') {
    AssertionResult.setFailure(true)
    AssertionResult.setFailureMessage('Missing current CSRF')
}
""")

def sampler(name, method, follow=False):
    node = copy.deepcopy(template)
    node.set("testname", name)

    setprop(node, "HTTPSampler.path", "/cek-luka")
    setprop(node, "HTTPSampler.method", method)

    setprop(
        node,
        "HTTPSampler.follow_redirects",
        str(follow).lower(),
        "boolProp"
    )

    setprop(
        node,
        "HTTPSampler.auto_redirects",
        "false",
        "boolProp"
    )

    setprop(
        node,
        "HTTPSampler.response_timeout",
        "60000"
    )

    for child in list(node):
        if child.get("name") in (
            "HTTPsampler.Arguments",
            "HTTPsampler.Files"
        ):
            node.remove(child)

    args = ET.SubElement(node, "elementProp", {
        "name": "HTTPsampler.Arguments",
        "elementType": "Arguments"
    })

    collection = ET.SubElement(
        args,
        "collectionProp",
        {"name": "Arguments.arguments"}
    )

    return node, collection

def argument(collection, name, value):
    node = ET.SubElement(collection, "elementProp", {
        "name": name,
        "elementType": "HTTPArgument"
    })

    prop(node, "boolProp",
         "HTTPArgument.always_encode", "true")

    prop(node, "stringProp",
         "Argument.name", name)

    prop(node, "stringProp",
         "Argument.value", value)

    prop(node, "stringProp",
         "Argument.metadata", "=")

    prop(node, "boolProp",
         "HTTPArgument.use_equals", "true")

payload = {
    "_token": "${csrf}",
    "aksi": "simpan",
    "anabul": "1",
    "lokasi": "0",
    "pola_visual": "luka-terbuka",
    "jawaban[G01]": "1",
    "jawaban[G04]": "0.6"
}

def create_post(name, photo=False):

    node, args = sampler(name, "POST")

    for key, value in payload.items():
        argument(args, key, value)

    if photo:
        fixture = (
            base / "fixtures/01_wound_detected.jpg"
        ).resolve()

        assert fixture.is_file()

        setprop(
            node,
            "HTTPSampler.DO_MULTIPART_POST",
            "true",
            "boolProp"
        )

        files = ET.SubElement(node, "elementProp", {
            "name": "HTTPsampler.Files",
            "elementType": "HTTPFileArgs"
        })

        collection = ET.SubElement(
            files,
            "collectionProp",
            {"name": "HTTPFileArgs.files"}
        )

        file_arg = ET.SubElement(
            collection,
            "elementProp",
            {
                "name": str(fixture),
                "elementType": "HTTPFileArg"
            }
        )

        prop(file_arg, "stringProp",
             "File.path", str(fixture))

        prop(file_arg, "stringProp",
             "File.paramname", "foto")

        prop(file_arg, "stringProp",
             "File.mimetype", "image/jpeg")

    subtree = add(group_tree, node)

    groovy(subtree, "Validate Save Redirect", """
try {
    assert prev.getResponseCode() == '302'

    def headers = prev.getResponseHeaders()

    assert headers =~ /(?im)^Location:.*\\/cek-luka/

} catch (Throwable e) {
    AssertionResult.setFailure(true)
    AssertionResult.setFailureMessage(
        'Screening save failed: ' + e.message
    )
}
""")

def create_result(name, photo=False):

    node, _ = sampler(name, "GET")
    subtree = add(group_tree, node)

    script = """
import org.jsoup.Jsoup

try {
    assert prev.getResponseCode() == '200'

    def body = prev.getResponseDataAsString()
    def doc = Jsoup.parse(body)

    assert body.contains(
        'Hasil skrining berhasil disimpan'
    )

    def field = doc.selectFirst(
        'input[name=skrining_tersimpan_id]'
    )

    assert field != null

    def id = field.attr('value')

    assert id.isInteger()
    assert id.toInteger() > 20

    assert id != vars.get('previous_screening_id')

    assert body.contains('Darurat Klinik')

    vars.put('previous_screening_id', id)

    PHOTO_ASSERTION

} catch (Throwable e) {
    AssertionResult.setFailure(true)
    AssertionResult.setFailureMessage(
        'Saved result validation failed: ' + e.message
    )
}
"""

    if photo:
        script = script.replace(
            "PHOTO_ASSERTION",
            """
assert body.contains('Confidence tertinggi')
assert body.contains('wound-yolov8n-v3-experimental')
assert doc.selectFirst(
    'svg[aria-label="Area deteksi model YOLO"]'
) != null
"""
        )
    else:
        script = script.replace(
            "PHOTO_ASSERTION", ""
        )

    groovy(
        subtree,
        "Validate Saved Screening Result",
        script
    )

    csrf_extractor(subtree)

create_post("JM16 - Save Screening Without Photo")
create_result("JM17 - Saved Result Without Photo")

create_post("JM18 - Save Screening With Photo", True)
create_result("JM19 - Saved Result With AI", True)

ET.indent(root, space="  ")
tree.write(target, encoding="UTF-8", xml_declaration=True)

check = ET.parse(target)

assert len(list(check.iter("ThreadGroup"))) == 1
assert len(list(check.iter("HTTPSamplerProxy"))) == 7

print("SCREENING INTEGRATION TEST PLAN CREATED")
print("Thread groups: 1")
print("HTTP samplers: 7")
print("Database writes per loop: 2")
print("Photo uploads per loop: 1")
print("File:", target.resolve())
