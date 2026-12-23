import xml.etree.ElementTree as ET
from pathlib import Path

root = ET.Element("jmeterTestPlan", {
    "version": "1.2",
    "properties": "5.0",
    "jmeter": "5.6.3"
})

def prop(parent, name, value, kind="stringProp"):
    node = ET.SubElement(parent, kind, {"name": name})
    node.text = str(value)
    return node

def component(parent, tag, gui, name):
    node = ET.SubElement(parent, tag, {
        "guiclass": gui,
        "testclass": tag,
        "testname": name,
        "enabled": "true"
    })
    tree = ET.SubElement(parent, "hashTree")
    return node, tree

tree = ET.SubElement(root, "hashTree")

plan, pt = component(
    tree, "TestPlan", "TestPlanGui",
    "GoPet - Smoke Testing"
)

prop(plan, "TestPlan.functional_mode", "false", "boolProp")
prop(plan, "TestPlan.serialize_threadgroups", "false", "boolProp")

args = ET.SubElement(plan, "elementProp", {
    "name": "TestPlan.user_defined_variables",
    "elementType": "Arguments"
})
ET.SubElement(args, "collectionProp", {
    "name": "Arguments.arguments"
})

tg, tt = component(
    pt, "ThreadGroup", "ThreadGroupGui",
    "GoPet Virtual Users"
)

prop(tg, "ThreadGroup.on_sample_error", "continue")
prop(tg, "ThreadGroup.num_threads", "${__P(users,1)}")
prop(tg, "ThreadGroup.ramp_time", "${__P(ramp,1)}")
prop(tg, "ThreadGroup.scheduler", "false", "boolProp")

loop = ET.SubElement(tg, "elementProp", {
    "name": "ThreadGroup.main_controller",
    "elementType": "LoopController",
    "guiclass": "LoopControlPanel",
    "testclass": "LoopController"
})

prop(loop, "LoopController.continue_forever", "false", "boolProp")
prop(loop, "LoopController.loops", "${__P(loops,3)}")

def assertion(parent, name, field, expected, mode):
    a, _ = component(
        parent, "ResponseAssertion",
        "AssertionGui", name
    )
    values = ET.SubElement(a, "collectionProp", {
        "name": "Asserion.test_strings"
    })
    prop(values, "0", expected)
    prop(a, "Assertion.test_field", field)
    prop(a, "Assertion.assume_success", "false", "boolProp")
    prop(a, "Assertion.test_type", mode, "intProp")

def request(name, port, path, expected):
    s, st = component(
        tt, "HTTPSamplerProxy",
        "HttpTestSampleGui", name
    )

    params = ET.SubElement(s, "elementProp", {
        "name": "HTTPsampler.Arguments",
        "elementType": "Arguments"
    })

    ET.SubElement(params, "collectionProp", {
        "name": "Arguments.arguments"
    })

    settings = {
        "domain": "127.0.0.1",
        "port": str(port),
        "protocol": "http",
        "path": path,
        "method": "GET",
        "connect_timeout": "5000",
        "response_timeout": "30000",
        "implementation": "HttpClient4"
    }

    for key, value in settings.items():
        prop(s, "HTTPSampler." + key, value)

    prop(s, "HTTPSampler.follow_redirects", "false", "boolProp")
    prop(s, "HTTPSampler.use_keepalive", "true", "boolProp")

    assertion(
        st, "HTTP Status 200",
        "Assertion.response_code", "200", 8
    )

    for text in expected:
        assertion(
            st, "Validate: " + text,
            "Assertion.response_data", text, 16
        )

request(
    "JM01 - AI Health Check",
    8001, "/health",
    ['"service":"gopet-ai"', '"model_ready":true']
)

request(
    "JM02 - Laravel Homepage",
    8002, "/", ["GoPet"]
)

request(
    "JM03 - Laravel Login Page",
    8002, "/login", ["login-email", "login-sandi"]
)

path = Path("testing/jmeter/plans/00_smoke_test.jmx")
path.parent.mkdir(parents=True, exist_ok=True)

ET.indent(root, space="  ")
ET.ElementTree(root).write(
    path, encoding="UTF-8", xml_declaration=True
)

ET.parse(path)

print("JMX GENERATION SUCCESS")
print("File:", path.resolve())
print("Size:", path.stat().st_size, "bytes")
print("Scenarios: 3")
print("Default users: 1")
print("Default loops: 3")
