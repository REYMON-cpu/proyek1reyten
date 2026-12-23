import subprocess
from uuid import uuid4
from urllib.parse import urlparse, parse_qs
import pytest
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC
from test_auth import browser, login, BASE_URL
from test_screening import open_screening, set_symptoms, save_screening, click

OWNER = 'owner.selenium@example.test'
DOCTOR = 'doctor.selenium@example.test'
MYSQL = r'C:\xampp\mysql\bin\mysql.exe'

def sql(query):
    assert BASE_URL == 'http://127.0.0.1:8002'
    return subprocess.check_output([MYSQL, '-u', 'root', '-D', 'gopet_selenium', '-N', '-B', '-e', query], text=True, encoding='utf-8').strip()

def wait(driver):
    return WebDriverWait(driver, 30)

def switch(driver, email):
    driver.execute_async_script('''
        const done = arguments[arguments.length - 1];
        const token = document.querySelector('input[name="_token"]');
        if (!token) { done(null); return; }

        fetch('/logout', {
            method: 'POST',
            body: new URLSearchParams({_token: token.value}),
            credentials: 'same-origin'
        })
        .then(r => done(r.status))
        .catch(e => done(String(e)));
    ''')

    driver.execute_script(
        "window.localStorage.clear(); window.sessionStorage.clear();"
    )

    driver.get("about:blank")
    driver.get(BASE_URL + "/login")
    driver.delete_all_cookies()
    driver.get(BASE_URL + "/login")

    wait(driver).until(
        EC.visibility_of_element_located((By.ID, "login-email"))
    )

    login(driver, email)

    if email == DOCTOR:
        driver.get(BASE_URL + "/mitra/skrining-pasien")
        wait(driver).until(
            EC.url_contains("/mitra/skrining-pasien")
        )
        wait(driver).until(
            EC.visibility_of_element_located(
                (By.XPATH, "//h2[normalize-space()='Skrining Pasien']")
            )
        )
    else:
        driver.get(BASE_URL + "/cek-luka")
        wait(driver).until(
            EC.visibility_of_element_located((By.ID, "cek-anabul"))
        )

    print(f"SESSION SWITCH SUCCESS: {email}")
    print(f"CURRENT URL: {driver.current_url}")


def create_shared(driver):
    open_screening(driver)
    set_symptoms(driver)
    rid = int(save_screening(driver))
    before = sql('SELECT COUNT(*) FROM skrining_luka')
    assert sql(f'SELECT dibagikan_at IS NULL FROM skrining_luka WHERE id_skrining={rid}') == '1'
    wait(driver).until(lambda d: d.find_element(By.NAME, 'penyedia_jasa_id').get_attribute('value') == '1')
    click(driver, driver.find_element(By.CSS_SELECTOR, 'button[name="aksi"][value="chat_tersimpan"]'))
    wait(driver).until(lambda d: sql(f'SELECT COUNT(*) FROM skrining_luka WHERE id_skrining={rid} AND id_penyedia=1 AND dibagikan_at IS NOT NULL') == '1')
    assert sql('SELECT COUNT(*) FROM skrining_luka') == before
    assert sql(f"SELECT COUNT(*) FROM chat_pesan WHERE id_pemilik=1 AND id_penyedia=1 AND pengirim='pemilik' AND pesan LIKE '[Hasil Cek Luka GoPet #{rid}]%'") == '1'
    return rid

def doctor_article(driver, rid):
    switch(driver, DOCTOR)
    driver.get(BASE_URL + '/mitra/skrining-pasien')
    article = wait(driver).until(EC.presence_of_element_located((By.XPATH, f"//article[.//textarea[@id='review-{rid}']]")))
    click(driver, article.find_element(By.TAG_NAME, 'summary'))
    wait(driver).until(EC.visibility_of_element_located((By.ID, f'review-{rid}')))
    return article

def review(driver, rid):
    article = doctor_article(driver, rid)
    note = '[SIMULASI SELENIUM] Catatan pengujian ' + uuid4().hex
    field = article.find_element(By.ID, f'review-{rid}')
    field.clear()
    field.send_keys(note)
    click(driver, article.find_element(By.XPATH, ".//button[normalize-space()='Simpan review']"))
    wait(driver).until(lambda d: sql(f'SELECT catatan FROM skrining_review WHERE id_skrining={rid} AND id_penyedia=1') == note)
    driver.get(BASE_URL + '/mitra/skrining-pasien')
    wait(driver).until(EC.presence_of_element_located((By.XPATH, f"//article[.//h3[starts-with(normalize-space(), '#{rid} ')]][.//span[normalize-space()='Sudah direview']]")))
    return note

def test_SEL12_chat_hasil_tersimpan(browser):
    rid = create_shared(browser)
    print(f'Shared without duplicate: #{rid}')

def test_SEL14_dokter_membuka_skrining(browser):
    rid = create_shared(browser)
    article = doctor_article(browser, rid)
    assert 'Darurat Klinik' in article.text
    browser.get(BASE_URL + f'/cek-luka/{rid}/detail')
    wait(browser).until(EC.visibility_of_element_located((By.XPATH, f"//h1[normalize-space()='Hasil Skrining #{rid}']")))

def test_SEL15_dokter_menyimpan_review(browser):
    rid = create_shared(browser)
    review(browser, rid)
    assert sql(f'SELECT COUNT(*) FROM skrining_review WHERE id_skrining={rid} AND id_penyedia=1') == '1'

def test_SEL16_pemilik_menerima_review(browser):
    rid = create_shared(browser)
    note = review(browser, rid)
    switch(browser, OWNER)
    browser.get(BASE_URL + f'/cek-luka/{rid}/detail')
    element = wait(browser).until(EC.presence_of_element_located((By.XPATH, f"//p[normalize-space()='{note}']")))
    browser.execute_script("arguments[0].scrollIntoView({block:'center'})", element)
    wait(browser).until(lambda d: element.is_displayed())
    assert element.text == note

def test_SEL17_saved_emergency_booking_blocked(browser):
    open_screening(browser)
    set_symptoms(browser)
    rid = int(save_screening(browser))
    assert sql(f'SELECT urgensi FROM skrining_luka WHERE id_skrining={rid}') == 'Darurat Klinik'
    assert not browser.find_elements(By.CSS_SELECTOR, 'button[name="aksi"][value="pesan_tersimpan"]')

def test_SEL18_logout_private_route(browser):
    open_screening(browser)
    # Real authenticated POST using the page's CSRF token, not cookie deletion.
    result = browser.execute_async_script('''const done=arguments[arguments.length-1];
    const token=document.querySelector('input[name="_token"]').value;
    fetch('/logout',{method:'POST',body:new URLSearchParams({_token:token}),credentials:'same-origin'}).then(r=>done(r.status)).catch(e=>done(String(e)));''')
    assert result == 200, result
    browser.get(BASE_URL + '/cek-luka')
    wait(browser).until(EC.visibility_of_element_located((By.ID,'login-email')))
    assert not browser.find_elements(By.ID,'cek-anabul')
