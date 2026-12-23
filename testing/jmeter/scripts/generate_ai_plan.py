import copy
import xml.etree.ElementTree as ET
from pathlib import Path

base = Path("testing/jmeter")
source = base / "plans/00_smoke_test_v2.jmx"
target = base / "plans/03_ai_inference.jmx"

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

group = next(root.iter("ThreadGroup"))

group_parent = next(
    p for p in root.iter("hashTree")
    if group in list(p)
)

index = list(group_parent).index(group)
group_tree = list(group_parent)[index + 1]

template = copy.deepcopy(
    next(root.iter("HTTPSamplerProxy"))
)

group_tree.clear()
group.set("testname", "GoPet AI Inference Load")

setprop(group, "ThreadGroup.on_sample_error", "continue")

def sampler(name, path, method="GET"):
    node = copy.deepcopy(template)
    node.set("testname", name)

    setprop(node, "HTTPSampler.domain", "127.0.0.1")
    setprop(node, "HTTPSampler.port", "8001")
    setprop(node, "HTTPSampler.path", path)
    setprop(node, "HTTPSampler.method", method)
    setprop(node, "HTTPSampler.response_timeout", "60000")
    setprop(node, "HTTPSampler.follow_redirects", "false", "boolProp")
    setprop(node, "HTTPSampler.auto_redirects", "false", "boolProp")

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

    ET.SubElement(args, "collectionProp", {
        "name": "Arguments.arguments"
    })

    return node

def assertion(parent, name, script):
    node = element(
        "JSR223Assertion",
        name,
        "TestBeanGUI"
    )

    prop(node, "stringProp", "scriptLanguage", "groovy")
    prop(node, "stringProp", "cacheKey", "true")
    prop(node, "stringProp", "script", script)

    add(parent, node)

health = sampler(
    "JM10 - AI Health Check",
    "/health"
)

subtree = add(group_tree, health)

assertion(subtree, "Validate AI Health", """
import groovy.json.JsonSlurper

try {
    assert prev.getResponseCode() == '200'

    def data = new JsonSlurper().parseText(
        prev.getResponseDataAsString()
    )

    assert data.service == 'gopet-ai'
    assert data.status == 'running'
    assert data.model_ready == true
    assert data.model_status == 'ready'
    assert data.model_version == 'wound-yolov8n-v3-experimental'

} catch (Throwable e) {
    AssertionResult.setFailure(true)
    AssertionResult.setFailureMessage(
        'Health validation failed: ' + e.message
    )
}
""")

prediction_assertion = """
import groovy.json.JsonSlurper

try {
    assert prev.getResponseCode() == '200'

    def data = new JsonSlurper().parseText(
        prev.getResponseDataAsString()
    )

    assert data.status == 'success'
    assert data.model_ready == true
    assert data.is_simulation == false
    assert data.model_version == 'wound-yolov8n-v3-experimental'

    assert data.wound_detected instanceof Boolean
    assert data.detection_count instanceof Number
    assert data.detection_count >= 0
    assert data.detections instanceof List
    assert data.detections.size() == data.detection_count

    assert data.wound_detected == (data.detection_count > 0)

    assert data.image.width > 0
    assert data.image.height > 0

    if (data.detection_count == 0) {
        assert data.max_confidence == null
    } else {
        assert data.max_confidence >= 0
        assert data.max_confidence <= 1

        data.detections.each { detection ->
            assert detection.class_name == 'wound'
            assert detection.class_id == 0
            assert detection.confidence >= 0
            assert detection.confidence <= 1

            def box = detection.bbox_normalized

            assert box != null
            assert box.x1 >= 0
            assert box.y1 >= 0
            assert box.x2 <= 1
            assert box.y2 <= 1
            assert box.x2 > box.x1
            assert box.y2 > box.y1
        }

        def maximum = data.detections.collect {
            it.confidence
        }.max()

        assert Math.abs(
            maximum.doubleValue() -
            data.max_confidence.doubleValue()
        ) <= 0.0001
    }

} catch (Throwable e) {
    AssertionResult.setFailure(true)
    AssertionResult.setFailureMessage(
        'Prediction validation failed: ' + e.message
    )
}
"""

fixtures = [
    (
        "JM11 - AI Predict Fixture 01",
        "01_wound_detected.jpg"
    ),
    (
        "JM12 - AI Predict Fixture 02",
        "02_wound_missed.jpg"
    )
]

for name, filename in fixtures:

    fixture = (base / "fixtures" / filename).resolve()

    assert fixture.is_file(), f"Missing fixture: {fixture}"

    node = sampler(name, "/predict", "POST")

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

    collection = ET.SubElement(files, "collectionProp", {
        "name": "HTTPFileArgs.files"
    })

    file_arg = ET.SubElement(collection, "elementProp", {
        "name": str(fixture),
        "elementType": "HTTPFileArg"
    })

    prop(file_arg, "stringProp",
         "File.path", str(fixture))

    prop(file_arg, "stringProp",
         "File.paramname", "file")

    prop(file_arg, "stringProp",
         "File.mimetype", "image/jpeg")

    subtree = add(group_tree, node)

    assertion(
        subtree,
        "Validate Real AI Prediction",
        prediction_assertion
    )

ET.indent(root, space="  ")
tree.write(target, encoding="UTF-8", xml_declaration=True)

check = ET.parse(target)

assert len(list(check.iter("ThreadGroup"))) == 1
assert len(list(check.iter("HTTPSamplerProxy"))) == 3
assert len(list(check.iter("JSR223Assertion"))) == 3

print("AI INFERENCE TEST PLAN CREATED")
print("Thread groups: 1")
print("HTTP samplers: 3")
print("JSON assertions: 3")
print("Real model inference: ENABLED")
print("File:", target.resolve())
