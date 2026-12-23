import copy
import xml.etree.ElementTree as ET
from pathlib import Path

base = Path("testing/jmeter")
source = base / "plans/01_public_endpoints.jmx"
target = base / "plans/02_authenticated_endpoints.jmx"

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

def add(parent, element):
    parent.append(element)
    return ET.SubElement(parent, "hashTree")

def element(tag, name, gui):
    return ET.Element(tag, {
        "guiclass": gui,
        "testclass": tag,
        "testname": name,
        "enabled": "true"
    })

original_group = next(root.iter("ThreadGroup"))
original_sampler = next(root.iter("HTTPSamplerProxy"))

group_parent = next(
    p for p in root.iter("hashTree")
    if original_group in list(p)
)

children = list(group_parent)
index = children.index(original_group)
original_group_tree = children[index + 1]

group_parent.remove(original_group_tree)
group_parent.remove(original_group)

def assertion(parent, name, field, expected, mode):
    node = element(
        "ResponseAssertion", name, "AssertionGui"
    )
    values = ET.SubElement(node, "collectionProp", {
        "name": "Asserion.test_strings"
    })
    prop(values, "stringProp", "expected", expected)
    prop(node, "stringProp", "Assertion.test_field", field)
    prop(node, "boolProp", "Assertion.assume_success", "false")
    prop(node, "intProp", "Assertion.test_type", mode)
    add(parent, node)

def sampler(parent, name, path, method="GET", follow=False):
    node = copy.deepcopy(original_sampler)
    node.set("testname", name)

    setprop(node, "HTTPSampler.domain", "127.0.0.1")
    setprop(node, "HTTPSampler.port", "8002")
    setprop(node, "HTTPSampler.path", path)
    setprop(node, "HTTPSampler.method", method)
    setprop(node, "HTTPSampler.follow_redirects",
            str(follow).lower(), "boolProp")
    setprop(node, "HTTPSampler.auto_redirects",
            "false", "boolProp")
    setprop(node, "HTTPSampler.response_timeout", "60000")

    old = node.find("./*[@name='HTTPsampler.Arguments']")
    if old is not None:
        node.remove(old)

    args = ET.SubElement(node, "elementProp", {
        "name": "HTTPsampler.Arguments",
        "elementType": "Arguments"
    })

    collection = ET.SubElement(args, "collectionProp", {
        "name": "Arguments.arguments"
    })

    subtree = add(parent, node)
    return subtree, collection

def argument(collection, name, value):
    node = ET.SubElement(collection, "elementProp", {
        "name": name,
        "elementType": "HTTPArgument"
    })

    prop(node, "boolProp", "HTTPArgument.always_encode", "true")
    prop(node, "stringProp", "Argument.name", name)
    prop(node, "stringProp", "Argument.value", value)
    prop(node, "stringProp", "Argument.metadata", "=")
    prop(node, "boolProp", "HTTPArgument.use_equals", "true")

def groovy(parent, tag, name, script):
    node = element(tag, name, "TestBeanGUI")
    prop(node, "stringProp", "scriptLanguage", "groovy")
    prop(node, "stringProp", "script", script)
    prop(node, "stringProp", "cacheKey", "true")
    add(parent, node)

roles = [
    (
        "Owner",
        "GOPET_OWNER_EMAIL",
        "/cek-luka",
        'id="cek-anabul"',
        4
    ),
    (
        "Doctor",
        "GOPET_DOCTOR_EMAIL",
        "/mitra/skrining-pasien",
        "Skrining Pasien",
        7
    )
]

for role, email_env, endpoint, marker, number in roles:

    group = copy.deepcopy(original_group)
    group.set("testname", f"{role} Authentication")

    setprop(group, "ThreadGroup.on_sample_error", "startnextloop")

    group_tree = add(group_parent, group)

    cookies = element(
        "CookieManager",
        f"{role} Session Cookies",
        "CookiePanel"
    )

    ET.SubElement(cookies, "collectionProp", {
        "name": "CookieManager.cookies"
    })

    prop(cookies, "boolProp",
         "CookieManager.clearEachIteration", "true")

    add(group_tree, cookies)

    # GET login page and extract CSRF
    subtree, _ = sampler(
        group_tree,
        f"JM{number:02d} - {role} Login Form",
        "/login",
        follow=True
    )

    assertion(subtree, "HTTP 200",
              "Assertion.response_code", "200", 8)

    extractor = element(
        "HtmlExtractor", "Extract CSRF", "HtmlExtractorGui"
    )

    prop(extractor, "stringProp", "HtmlExtractor.refname", "csrf")
    prop(extractor, "stringProp", "HtmlExtractor.expr",
         "input[name=_token]")
    prop(extractor, "stringProp", "HtmlExtractor.attribute", "value")
    prop(extractor, "stringProp", "HtmlExtractor.match_number", "1")
    prop(extractor, "stringProp", "HtmlExtractor.default", "MISSING")

    add(subtree, extractor)

    groovy(subtree, "JSR223Assertion", "Validate CSRF", """
if (!vars.get('csrf') || vars.get('csrf') == 'MISSING') {
    AssertionResult.setFailure(true)
    AssertionResult.setFailureMessage('CSRF token missing')
}
""")

    # POST login
    subtree, args = sampler(
        group_tree,
        f"JM{number+1:02d} - {role} Login POST",
        "/login",
        method="POST",
        follow=False
    )

    argument(args, "_token", "${csrf}")
    argument(args, "email", "${test_email}")
    argument(args, "password", "${test_password}")

    groovy(subtree, "JSR223PreProcessor", "Read Test Credentials", f"""
def email = System.getenv('{email_env}')
def password = System.getenv('GOPET_TEST_PASSWORD')

if (!email || !password) {{
    throw new IllegalStateException('Missing test credentials')
}}

vars.put('test_email', email)
vars.put('test_password', password)
""")

    assertion(subtree, "Login redirect",
              "Assertion.response_code", "302", 8)

    # Protected endpoint, without following redirects
    subtree, _ = sampler(
        group_tree,
        f"JM{number+2:02d} - {role} Protected Page",
        endpoint,
        follow=False
    )

    assertion(subtree, "HTTP 200",
              "Assertion.response_code", "200", 8)

    assertion(subtree, "Protected content",
              "Assertion.response_data", marker, 16)

# Run groups sequentially to isolate role performance
plan = next(root.iter("TestPlan"))
setprop(plan, "TestPlan.serialize_threadgroups", "true", "boolProp")

ET.indent(root, space="  ")
tree.write(target, encoding="UTF-8", xml_declaration=True)

check = ET.parse(target)

assert len(list(check.iter("ThreadGroup"))) == 2
assert len(list(check.iter("HTTPSamplerProxy"))) == 6
assert len(list(check.iter("CookieManager"))) == 2

print("AUTHENTICATED TEST PLAN CREATED")
print("Thread groups: 2")
print("HTTP samplers: 6")
print("Cookie managers: 2")
print("Password stored in JMX: NO")
print("File:", target.resolve())
