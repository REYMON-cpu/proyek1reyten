import os
from pathlib import Path

import pytest
from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC

BASE_URL = "http://127.0.0.1:8002"
PASSWORD = os.environ["GOPET_TEST_PASSWORD"]

@pytest.fixture
def browser(request):
    options = webdriver.ChromeOptions()
    options.add_argument("--window-size=1440,1000")
    options.add_argument("--disable-notifications")
    driver = webdriver.Chrome(options=options)
    driver.set_page_load_timeout(60)

    yield driver

    try:
        driver.save_screenshot(
            str(Path("screenshots") / f"{request.node.name}.png")
        )
    finally:
        driver.quit()


def login(driver, email):
    wait = WebDriverWait(driver, 25)
    driver.get(BASE_URL + "/login")

    email_input = wait.until(
        EC.visibility_of_element_located((By.ID, "login-email"))
    )
    email_input.send_keys(email)

    driver.find_element(By.ID, "login-sandi").send_keys(PASSWORD)

    wait.until(
        EC.element_to_be_clickable((
            By.XPATH,
            "//button[normalize-space()='Masuk ke GoPet']"
        ))
    ).click()

    wait.until(
        EC.invisibility_of_element_located((By.ID, "login-email"))
    )


def test_SEL01_login_pemilik(browser):
    login(browser, "owner.selenium@example.test")

    browser.get(BASE_URL + "/cek-luka")

    WebDriverWait(browser, 25).until(
        EC.visibility_of_element_located((By.ID, "cek-anabul"))
    )

    assert "/cek-luka" in browser.current_url


def test_SEL02_halaman_cek_luka(browser):
    login(browser, "owner.selenium@example.test")
    browser.get(BASE_URL + "/cek-luka")

    wait = WebDriverWait(browser, 25)

    for element_id in ["cek-anabul", "cek-lokasi"]:
        assert wait.until(
            EC.visibility_of_element_located((By.ID, element_id))
        )

    assert browser.find_element(By.ID, "foto-luka")
    assert "Gejala Klinis Tambahan" in browser.page_source


def test_SEL13_login_dokter(browser):
    login(browser, "doctor.selenium@example.test")

    browser.get(BASE_URL + "/mitra/skrining-pasien")

    WebDriverWait(browser, 25).until(
        EC.visibility_of_element_located((
            By.XPATH,
            "//h2[normalize-space()='Skrining Pasien']"
        ))
    )

    assert "/mitra/skrining-pasien" in browser.current_url


def test_SEC01_akses_tanpa_login(browser):
    browser.get(BASE_URL + "/cek-luka")

    WebDriverWait(browser, 25).until(
        EC.visibility_of_element_located((By.ID, "login-email"))
    )

    assert not browser.find_elements(By.ID, "cek-anabul")
