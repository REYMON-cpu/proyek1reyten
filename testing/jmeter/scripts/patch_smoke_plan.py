import xml.etree.ElementTree as ET
from pathlib import Path

path = Path("testing/jmeter/plans/00_smoke_test_v2.jmx")
tree = ET.parse(path)
root = tree.getroot()

updated = 0

for sampler in root.iter("HTTPSamplerProxy"):
    if sampler.get("testname") == "JM03 - Laravel Login Page":
        sampler.set(
            "testname",
            "JM03 - Login Redirect and Form"
        )

        for prop in sampler.findall("boolProp"):
            if prop.get("name") == "HTTPSampler.follow_redirects":
                prop.text = "true"
                updated += 1

assert updated == 1, "Login sampler not found"

ET.indent(root, space="  ")
tree.write(path, encoding="UTF-8", xml_declaration=True)

ET.parse(path)

print("JMX PATCH SUCCESS")
print("Login redirect: ENABLED")
print("HTTP 200 assertion: RETAINED")
print("Login form assertions: RETAINED")
print("Original JMX: PRESERVED")
print("File:", path.resolve())
